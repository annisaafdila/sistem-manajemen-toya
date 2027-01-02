<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotaWhatsappTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_generate_sequential_invoice_number_in_correct_format(): void
    {
        $order1 = Order::create([
            'order_number' => 'TY-20261103-TEST01',
            'customer_name' => 'Budi Santoso',
            'customer_phone' => '081234567890',
            'product_type' => 'campuran',
            'qty_isi_ulang' => 3,
            'qty_galon_baru' => 1,
            'quantity' => 4,
            'unit_price' => 8500,
            'shipping_cost' => 2000,
            'total' => 36000,
            'delivery_method' => 'diantar',
            'payment_method' => 'cod',
            'status' => 'dikonfirmasi',
            'payment_status' => 'belum_dibayar',
        ]);

        $order2 = Order::create([
            'order_number' => 'TY-20261103-TEST02',
            'customer_name' => 'Siti Aminah',
            'customer_phone' => '081298765432',
            'product_type' => 'isi_ulang',
            'qty_isi_ulang' => 2,
            'qty_galon_baru' => 0,
            'quantity' => 2,
            'unit_price' => 8000,
            'shipping_cost' => 2000,
            'total' => 18000,
            'delivery_method' => 'diantar',
            'payment_method' => 'transfer',
            'status' => 'dikonfirmasi',
            'payment_status' => 'belum_dibayar',
        ]);

        $inv1 = $order1->generateInvoiceNumber('Admin Operasional');
        $inv2 = $order2->generateInvoiceNumber('Admin Operasional');

        $expectedPrefix = 'NOTA/TOYA/'.now()->format('Y/m').'/';

        $this->assertSame($expectedPrefix.'0001', $inv1);
        $this->assertSame($expectedPrefix.'0002', $inv2);
        $this->assertSame('Admin Operasional', $order1->fresh()->cashier_name);
    }

    public function test_whatsapp_nota_message_format_matches_specification(): void
    {
        $order = Order::create([
            'order_number' => 'TY-20261103-TEST03',
            'customer_name' => 'Budi Santoso',
            'customer_phone' => '081234567890',
            'product_type' => 'campuran',
            'qty_isi_ulang' => 3,
            'qty_galon_baru' => 1,
            'quantity' => 4,
            'unit_price' => 8500,
            'shipping_cost' => 2000,
            'total' => 36000,
            'delivery_method' => 'diantar',
            'payment_method' => 'cod',
            'status' => 'selesai',
            'payment_status' => 'lunas',
        ]);

        $msg = $order->whatsappNotaMessage('Admin Operasional');

        $this->assertStringContainsString('*TOYA+*', $msg);
        $this->assertStringContainsString('*Nota Penjualan Galon*', $msg);
        $this->assertStringContainsString('No Nota : NOTA/TOYA/'.now()->format('Y/m').'/0001', $msg);
        $this->assertStringContainsString('Pelanggan: Budi Santoso', $msg);
        $this->assertStringContainsString('Isi Ulang    3 x', $msg);
        $this->assertStringContainsString('Beli Kemasan 1 x', $msg);
        $this->assertStringContainsString('Ongkir', $msg);
        $this->assertStringContainsString('*TOTAL', $msg);
        $this->assertStringContainsString('Bayar : COD', $msg);
        $this->assertStringContainsString('Status : LUNAS', $msg);
        $this->assertStringContainsString('Petugas: Admin Operasional', $msg);
        $this->assertStringContainsString('Terimakasih telah memilih toya', $msg);

        $waUrl = $order->whatsappNotaUrl('Admin Operasional');
        $this->assertStringStartsWith('https://wa.me/6281234567890?text=', $waUrl);
    }

    public function test_admin_can_view_invoice_page_and_whatsapp_redirect(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $order = Order::create([
            'order_number' => 'TY-20261103-TEST04',
            'customer_name' => 'Ahmad Dani',
            'customer_phone' => '081345678901',
            'product_type' => 'isi_ulang',
            'qty_isi_ulang' => 5,
            'qty_galon_baru' => 0,
            'quantity' => 5,
            'unit_price' => 8000,
            'shipping_cost' => 0,
            'total' => 40000,
            'delivery_method' => 'diantar',
            'payment_method' => 'qris',
            'status' => 'diproses',
            'payment_status' => 'lunas',
        ]);

        // Cetak Nota A5
        $responseA5 = $this->actingAs($admin)->get(route('admin.orders.print-invoice', ['order' => $order, 'format' => 'a5']));
        $responseA5->assertStatus(200);
        $responseA5->assertSee('NOTA PENJUALAN GALON');
        $responseA5->assertSee('Format A5 Standar');
        $responseA5->assertSee('Struk Thermal 58 mm');
        $responseA5->assertSee('Kirim ke WhatsApp');

        // Cetak Nota Thermal 58 mm
        $responseThermal = $this->actingAs($admin)->get(route('admin.orders.print-invoice', ['order' => $order, 'format' => 'thermal58']));
        $responseThermal->assertStatus(200);
        $responseThermal->assertSee('sheet-thermal');
        $responseThermal->assertSee('sheet-thermal-58');
        $responseThermal->assertSee('Nota Penjualan Galon');

        // Cetak Nota Thermal 80 mm
        $responseThermal80 = $this->actingAs($admin)->get(route('admin.orders.print-invoice', ['order' => $order, 'format' => 'thermal80', 'autoprint' => '1']));
        $responseThermal80->assertStatus(200);
        $responseThermal80->assertSee('sheet-thermal-80');
        $responseThermal80->assertSee('window.print()');

        // Redirect Kirim Nota WA
        $responseWa = $this->actingAs($admin)->get(route('admin.orders.whatsapp-nota', $order));
        $responseWa->assertRedirect();
        $this->assertStringStartsWith('https://wa.me/6281345678901', $responseWa->headers->get('Location'));
    }

    public function test_manager_can_access_reports_in_readonly_mode(): void
    {
        $manager = User::factory()->create([
            'role' => 'manager',
            'is_active' => true,
        ]);

        $order = Order::create([
            'order_number' => 'TY-20261103-MGR01',
            'customer_name' => 'Pelanggan Setia',
            'customer_phone' => '081234567890',
            'product_type' => 'isi_ulang',
            'qty_isi_ulang' => 4,
            'qty_galon_baru' => 0,
            'quantity' => 4,
            'unit_price' => 8000,
            'shipping_cost' => 2000,
            'total' => 34000,
            'delivery_method' => 'diantar',
            'payment_method' => 'cod',
            'status' => 'selesai',
            'payment_status' => 'lunas',
        ]);

        // Manager can view reports page
        $res = $this->actingAs($manager)->get(route('admin.reports.index'));
        $res->assertStatus(200);
        $res->assertSee('Laporan Penjualan & Keuangan TOYA+');

        // Manager cannot modify data (POST is blocked by EnsureAdminAccess)
        $postRes = $this->actingAs($manager)->post(route('admin.orders.quick-status', $order), [
            'status' => 'diproses',
        ]);
        $postRes->assertSessionHas('error');
    }

    public function test_courier_name_appears_in_order_detail_view_and_whatsapp_nota_and_preview(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $order = Order::create([
            'order_number' => 'TY-20261118-TEST99',
            'customer_name' => 'Budi Santoso',
            'customer_phone' => '081234567890',
            'product_type' => 'isi_ulang',
            'qty_isi_ulang' => 2,
            'qty_galon_baru' => 0,
            'quantity' => 2,
            'unit_price' => 7000,
            'shipping_cost' => 0,
            'total' => 14000,
            'delivery_method' => 'diantar',
            'courier_name' => 'Dedi',
            'payment_method' => 'tunai',
            'status' => 'diproses',
            'payment_status' => 'lunas',
        ]);

        // 1. WhatsApp nota message contains courier name
        $msg = $order->whatsappNotaMessage('Admin TOYA');
        $this->assertStringContainsString('Kurir  : Dedi', $msg);

        // 2. Order detail page (show) displays courier name
        $showRes = $this->actingAs($admin)->get(route('admin.orders.show', $order));
        $showRes->assertStatus(200);
        $showRes->assertSee('Pengantar / Kurir');
        $showRes->assertSee('Dedi');

        // 3. Orders index page displays courier in delivery column and preview data
        $indexRes = $this->actingAs($admin)->get(route('admin.orders.index'));
        $indexRes->assertStatus(200);
        $indexRes->assertSee('Kurir: Dedi');
        $indexRes->assertSee('courier_name');

        // 4. Update order allows updating courier
        $updateRes = $this->actingAs($admin)->put(route('admin.orders.update', $order), [
            'customer_name' => 'Budi Santoso',
            'customer_phone' => '081234567890',
            'qty_isi_ulang' => 2,
            'qty_galon_baru' => 0,
            'delivery_method' => 'diantar',
            'courier_name' => 'Eko',
            'payment_method' => 'tunai',
            'payment_status' => 'lunas',
        ]);
        $updateRes->assertSessionHas('success');
        $this->assertSame('Eko', $order->fresh()->courier_name);
    }

    public function test_receipt_phone_address_and_footer_settings_apply_to_nota_and_print_invoice_and_canvas_centers_header(): void
    {
        $owner = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        Setting::setValue('receipt_address', 'Jl. Wayu No. 99, Tritih');
        Setting::setValue('receipt_phone', '088229592555');
        Setting::setValue('receipt_footer_note', 'Terima kasih atas pesanan Anda! Air murni, higienis & segar.');

        $order = Order::create([
            'order_number' => 'TY-20270102-DHTHOD',
            'customer_name' => 'GSC Pusat',
            'customer_phone' => '081234567890',
            'product_type' => 'isi_ulang',
            'qty_isi_ulang' => 2,
            'qty_galon_baru' => 0,
            'quantity' => 2,
            'unit_price' => 7000,
            'shipping_cost' => 0,
            'total' => 14000,
            'delivery_method' => 'diantar',
            'courier_name' => 'Eko',
            'payment_method' => 'tunai',
            'status' => 'selesai',
            'payment_status' => 'lunas',
        ]);

        // 1. Halaman Daftar Pesanan (Modal & Canvas Share WA)
        $indexRes = $this->actingAs($owner)->get(route('admin.orders.index'));
        $indexRes->assertOk();
        $indexRes->assertSee('id="notaReceiptPhone">088229592555<', false);
        $indexRes->assertSee('id="notaReceiptAddress">Jl. Wayu No. 99, Tritih<', false);
        $indexRes->assertSee('Terima kasih atas pesanan Anda! Air murni, higienis &amp; segar.', false);
        $indexRes->assertSee('ctx.textAlign = \'center\';', false);

        // 2. Halaman Detail Pesanan (Modal & Canvas Share WA)
        $showRes = $this->actingAs($owner)->get(route('admin.orders.show', $order));
        $showRes->assertOk();
        $showRes->assertSee('id="notaReceiptPhone">088229592555<', false);
        $showRes->assertSee('id="notaReceiptAddress">Jl. Wayu No. 99, Tritih<', false);
        $showRes->assertSee('Terima kasih atas pesanan Anda! Air murni, higienis &amp; segar.', false);
        $showRes->assertSee('ctx.textAlign = \'center\';', false);

        // 3. Halaman Cetak Nota Thermal & A5
        $printRes = $this->actingAs($owner)->get(route('admin.orders.print-invoice', ['order' => $order, 'format' => 'thermal58']));
        $printRes->assertOk();
        $printRes->assertSee('088229592555');
        $printRes->assertSee('Jl. Wayu No. 99, Tritih');
        $printRes->assertSee('Terima kasih atas pesanan Anda! Air murni, higienis &amp; segar.', false);

        // 4. Kasir POS Nota
        $kasirRes = $this->actingAs($owner)->get(route('admin.kasir.index'));
        $kasirRes->assertOk();
        $kasirRes->assertSee('088229592555');
        $kasirRes->assertSee('Jl. Wayu No. 99, Tritih');

        // 5. Jika receipt_phone masih bawaan dummy 0812-0000-0000 namun admin_wa sudah diisi admin, nota otomatis memakai admin_wa
        Setting::setValue('receipt_phone', '0812-0000-0000');
        Setting::setValue('admin_wa', '6288229592555');
        $this->assertSame('088229592555', Setting::receiptPhone());
    }
}
