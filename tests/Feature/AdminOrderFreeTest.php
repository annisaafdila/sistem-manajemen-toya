<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use App\Support\SpreadsheetReportImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AdminOrderFreeTest extends TestCase
{
    use RefreshDatabase;

    public function test_free_tab_is_displayed_next_to_piutang_and_filters_free_orders(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        // 1. Order free
        $freeOrder = Order::create([
            'order_number' => 'TY-FREE-01',
            'customer_name' => 'Eko toya',
            'customer_phone' => '08123456789',
            'service_area' => 'Kota',
            'address' => 'Jl. Eko',
            'quantity' => 1,
            'qty_isi_ulang' => 1,
            'unit_price' => 0,
            'total' => 0,
            'delivery_method' => 'diantar',
            'payment_method' => 'tunai',
            'payment_status' => 'lunas',
            'status' => 'selesai',
            'product_type' => 'free',
            'notes' => 'Free galon karyawan',
        ]);

        // 2. Order piutang
        $piutangOrder = Order::create([
            'order_number' => 'TY-PIUTANG-01',
            'customer_name' => 'Budi Piutang',
            'customer_phone' => '08123456788',
            'service_area' => 'Kota',
            'address' => 'Jl. Budi',
            'quantity' => 2,
            'qty_isi_ulang' => 2,
            'unit_price' => 7000,
            'total' => 14000,
            'delivery_method' => 'diantar',
            'payment_method' => 'piutang',
            'payment_status' => 'belum_dibayar',
            'status' => 'diproses',
        ]);

        // Buka halaman index pesanan
        $res = $this->actingAs($admin)->get(route('admin.orders.index'));
        $res->assertOk();
        $res->assertSee('Free (1)');
        $res->assertSee('Piutang (1)');
        $res->assertSee('Pengantar:');
        $res->assertSee('Eko');

        // Buka tab Free
        $resFree = $this->actingAs($admin)->get(route('admin.orders.index', ['status' => 'free']));
        $resFree->assertOk();
        $resFree->assertSee('TY-FREE-01');
        $resFree->assertSee('Free (Rp 0)');
        $resFree->assertDontSee('TY-PIUTANG-01');

        // Buka tab Piutang - tidak boleh memunculkan order free
        $resPiutang = $this->actingAs($admin)->get(route('admin.orders.index', ['status' => 'belum_lunas']));
        $resPiutang->assertOk();
        $resPiutang->assertSee('TY-PIUTANG-01');
        $resPiutang->assertDontSee('TY-FREE-01');
    }

    public function test_spreadsheet_importer_parses_and_imports_free_order_from_exported_excel(): void
    {
        $csvContent = implode("\n", [
            'No,Tanggal,Customer,Nama Customer,Kode Barang,Nama Barang,Qty,Satuan,Harga Jual,Total Harga Jual,Jenis Pembayaran,Jenis Pengiriman,Nama Kurir',
            '94,09/10/2026,CU-10196,Eko toya,free,Air isi ulang,1,Galon,Rp -,Rp -,Tunai,Diantar,Eko',
        ]);

        $tmpFile = tempnam(sys_get_temp_dir(), 'test_import_').'.csv';
        file_put_contents($tmpFile, $csvContent);

        $parsed = SpreadsheetReportImporter::parseFile($tmpFile, 'penjualan-oktober-2026.csv', 'auto');
        @unlink($tmpFile);

        $this->assertCount(1, $parsed['rows']);
        $row = $parsed['rows'][0];

        $this->assertSame('income', $row['kind']);
        $this->assertTrue($row['is_free']);
        $this->assertSame('Eko toya', $row['customer_name']);
        $this->assertSame('CU-10196', $row['customer_code']);
        $this->assertSame('Eko', $row['courier_name']);
        $this->assertSame('free', $row['product_code']);
        $this->assertSame(0, $row['total']);
        $this->assertSame(0, $row['unit_price']);
        $this->assertSame(1, $row['total_qty']);

        // Sekarang tes import spreadsheet via AdminDashboardController
        $admin = User::factory()->create(['role' => 'admin']);
        $uploaded = UploadedFile::fake()->createWithContent('penjualan-oktober-2026.csv', $csvContent);

        $response = $this->actingAs($admin)->post(route('admin.dashboard.import'), [
            'spreadsheet_file' => $uploaded,
            'import_type' => 'auto',
        ]);

        $response->assertRedirect();

        $savedOrder = Order::where('customer_name', 'Eko toya')->first();
        $this->assertNotNull($savedOrder);
        $this->assertSame(0, (int) $savedOrder->total);
        $this->assertSame(0, (int) $savedOrder->unit_price);
        $this->assertSame('free', $savedOrder->product_type);
        $this->assertSame('Eko', $savedOrder->courier_name);
        $this->assertSame('lunas', $savedOrder->payment_status);
        $this->assertTrue($savedOrder->isFreeOrder());

        // Verifikasi relasi item
        $this->assertDatabaseHas('order_items', [
            'order_id' => $savedOrder->id,
            'product_code' => 'free',
            'unit_price' => 0,
            'subtotal' => 0,
        ]);
    }
}
