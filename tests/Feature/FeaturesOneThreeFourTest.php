<?php

namespace Tests\Feature;

use App\Models\Courier;
use App\Models\Customer;
use App\Models\Order;
use App\Models\User;
use App\Support\ToyaExcelReportBuilder;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeaturesOneThreeFourTest extends TestCase
{
    use RefreshDatabase;

    protected function createAdmin(): User
    {
        return User::factory()->create([
            'role' => 'admin',
        ]);
    }

    /**
     * Test Fitur 1: Rekap Piutang per Pelanggan & Sort most_debt & Kasir Alert.
     */
    public function test_customer_receivables_sorting_and_kasir_alert(): void
    {
        $admin = $this->createAdmin();

        $c1 = Customer::create([
            'name' => 'Pelanggan Lunas',
            'phone' => '081234567891',
            'customer_code' => 'CU-10001',
        ]);

        $c2 = Customer::create([
            'name' => 'Pelanggan Berutang',
            'phone' => '081234567892',
            'customer_code' => 'CU-10002',
        ]);

        // Order lunas untuk c1
        Order::create([
            'order_number' => 'ORD-TEST-001',
            'customer_id' => $c1->id,
            'customer_name' => $c1->name,
            'customer_phone' => $c1->phone,
            'quantity' => 2,
            'delivery_method' => 'diantar',
            'total' => 20000,
            'paid_amount' => 20000,
            'payment_status' => 'lunas',
            'payment_method' => 'tunai',
            'status' => 'selesai',
        ]);

        // Order belum lunas / piutang untuk c2
        Order::create([
            'order_number' => 'ORD-TEST-002',
            'customer_id' => $c2->id,
            'customer_name' => $c2->name,
            'customer_phone' => $c2->phone,
            'quantity' => 5,
            'delivery_method' => 'diantar',
            'total' => 50000,
            'paid_amount' => 10000,
            'payment_status' => 'sebagian',
            'payment_method' => 'piutang',
            'status' => 'dikirim',
        ]);

        $this->assertEquals(0, $c1->unpaidReceivables());
        $this->assertEquals(40000, $c2->unpaidReceivables());
        $this->assertNotNull($c2->whatsappBillingReminderUrl());
        $this->assertStringContainsString('40.000', $c2->whatsappBillingReminderUrl());

        // Test sorting by most_debt di admin.customers.index
        $res = $this->actingAs($admin)->get(route('admin.customers.index', ['sort' => 'most_debt']));
        $res->assertOk();
        $res->assertSee('Piutang tertinggi');
        $res->assertSee('40.000');

        // Test Kasir Customer Lookup returns unpaid_receivable
        $kasirRes = $this->actingAs($admin)->get(route('admin.kasir.search-customers', ['q' => 'Berutang']));
        $kasirRes->assertOk();
        $kasirRes->assertJsonFragment([
            'id' => $c2->id,
            'unpaid_receivable' => 40000,
        ]);
    }

    /**
     * Test Fitur 3: Ekspor Excel Pivot & Cetak PDF Laporan Keuangan memuat Piutang.
     */
    public function test_financial_report_and_excel_pivot_include_receivables(): void
    {
        $admin = $this->createAdmin();

        $order = Order::create([
            'order_number' => 'ORD-FIN-001',
            'customer_name' => 'Budi',
            'customer_phone' => '081299990000',
            'delivery_method' => 'diantar',
            'total' => 100000,
            'paid_amount' => 60000,
            'payment_status' => 'sebagian',
            'payment_method' => 'piutang',
            'status' => 'selesai',
            'quantity' => 10,
        ]);
        $order->created_at = Carbon::create(2026, 10, 15, 10, 0, 0);
        $order->saveQuietly();

        // Test Print PDF
        $printRes = $this->actingAs($admin)->get(route('admin.finance.print-report', [
            'date_from' => '2026-10-01',
            'date_to' => '2026-10-31',
        ]));
        $printRes->assertOk();
        $printRes->assertSee('Total Omzet');
        $printRes->assertSee('Pemasukan Real (Kas)');
        $printRes->assertSee('Piutang Berjalan');
        $printRes->assertSee('Laba Setelah Piutang');
        $printRes->assertSee('40.000'); // 100k - 60k = 40k piutang

        // Test Excel workbook exporter generates sheets without exception
        $response = ToyaExcelReportBuilder::downloadTransactionWorkbook('all', '2026-10-01', '2026-10-31');
        $this->assertEquals(200, $response->getStatusCode());
    }

    /**
     * Test Fitur 4: Kirim List Antaran ke WhatsApp Kurir.
     */
    public function test_courier_whatsapp_manifest_redirect(): void
    {
        $admin = $this->createAdmin();

        $courier = Courier::create([
            'name' => 'Eko',
            'phone' => '081234567890',
            'is_active' => true,
        ]);

        Order::create([
            'order_number' => 'ORD-DELIV-001',
            'customer_name' => 'Ibu Siti',
            'customer_phone' => '081255556666',
            'address' => 'Jl. Anggrek No. 12',
            'delivery_method' => 'diantar',
            'courier_name' => 'Eko',
            'quantity' => 3,
            'total' => 24000,
            'paid_amount' => 0,
            'payment_status' => 'belum_dibayar',
            'payment_method' => 'cod',
            'status' => 'diproses',
            'created_at' => now(),
        ]);

        $res = $this->actingAs($admin)->get(route('admin.couriers.whatsapp-manifest', [
            'courier' => 'Eko',
            'date' => now()->toDateString(),
        ]));

        $res->assertStatus(302);
        $redirectUrl = $res->headers->get('Location');
        $this->assertStringContainsString('wa.me/6281234567890', $redirectUrl);
        $this->assertStringContainsString('DAFTAR%20ANTARAN%20TOYA%2B', $redirectUrl);
        $this->assertStringContainsString('Ibu%20Siti', $redirectUrl);
        $this->assertStringContainsString('Tagih%20COD', $redirectUrl);
    }
}
