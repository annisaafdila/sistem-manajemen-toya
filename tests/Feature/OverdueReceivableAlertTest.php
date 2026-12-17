<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class OverdueReceivableAlertTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create([
            'role' => 'admin',
        ]);
    }

    public function test_order_model_detects_overdue_receivables_properly(): void
    {
        $customer = Customer::create([
            'customer_code' => 'CU-8888',
            'name' => 'Pak Haji Slamet',
            'phone' => '081234567899',
            'address' => 'Jl. Jeruk No. 5',
        ]);

        $order = Order::create([
            'order_number' => 'ORD-OVERDUE-01',
            'customer_id' => $customer->id,
            'customer_name' => 'Pak Haji Slamet',
            'customer_phone' => '081234567899',
            'address' => 'Jl. Jeruk No. 5',
            'delivery_method' => 'diantar',
            'payment_method' => 'piutang',
            'payment_status' => 'belum_dibayar',
            'status' => 'selesai',
            'quantity' => 3,
            'qty_isi_ulang' => 3,
            'unit_price' => 7000,
            'total' => 21000,
        ]);

        // When created today, not overdue (>30 days)
        $this->assertFalse($order->isOverdueReceivable(30));

        // Set created_at and invoice_date to 40 days ago
        DB::table('orders')->where('id', $order->id)->update([
            'created_at' => now()->subDays(40)->toDateTimeString(),
            'invoice_date' => now()->subDays(40)->toDateString(),
        ]);
        $order->refresh();

        $this->assertTrue($order->isOverdueReceivable(30));
        $this->assertGreaterThanOrEqual(39, $order->receivableDaysCount());

        // WhatsApp reminder link generated
        $waUrl = $order->receivableReminderWhatsAppUrl();
        $this->assertNotNull($waUrl);
        $this->assertStringContainsString('6281234567899', $waUrl);
        $this->assertStringContainsString(rawurlencode('Pak Haji Slamet'), $waUrl);
        $this->assertStringContainsString(rawurlencode('Rp 21.000'), $waUrl);

        // When paid, no longer overdue
        $order->payment_status = 'lunas';
        $order->save();
        $this->assertFalse($order->isOverdueReceivable(30));
    }

    public function test_dashboard_and_orders_page_render_overdue_warning_banner(): void
    {
        $customer = Customer::create([
            'customer_code' => 'CU-8889',
            'name' => 'Ibu Siti',
            'phone' => '081298765432',
            'address' => 'Jl. Mangga No. 2',
        ]);

        $order = Order::create([
            'order_number' => 'ORD-OVERDUE-02',
            'customer_id' => $customer->id,
            'customer_name' => 'Ibu Siti',
            'customer_phone' => '081298765432',
            'address' => 'Jl. Mangga No. 2',
            'delivery_method' => 'diantar',
            'payment_method' => 'piutang',
            'payment_status' => 'belum_dibayar',
            'status' => 'selesai',
            'quantity' => 2,
            'qty_isi_ulang' => 2,
            'unit_price' => 7000,
            'total' => 14000,
        ]);

        DB::table('orders')->where('id', $order->id)->update([
            'created_at' => now()->subDays(45)->toDateTimeString(),
            'invoice_date' => now()->subDays(45)->toDateString(),
        ]);

        // Check Dashboard (should NOT show overdue warning banner per user request)
        $dashRes = $this->actingAs($this->admin)->get(route('admin.dashboard'));
        $dashRes->assertOk();
        $dashRes->assertDontSee('Peringatan: Terdapat');
        $dashRes->assertDontSee('Perhatian: 1 Tagihan Piutang Menunggak');

        // Check Orders page on default "Semua" tab (should NOT show overdue warning banner)
        $allOrdersRes = $this->actingAs($this->admin)->get(route('admin.orders.index'));
        $allOrdersRes->assertOk();
        $allOrdersRes->assertDontSee('Peringatan: Terdapat 1 Transaksi Piutang Menunggak');

        // Check Orders page on dedicated "Piutang" tab (status=belum_lunas) (DOES show overdue warning banner)
        $ordRes = $this->actingAs($this->admin)->get(route('admin.orders.index', ['status' => 'belum_lunas']));
        $ordRes->assertOk();
        $ordRes->assertSee('Peringatan: Terdapat 1 Transaksi Piutang Menunggak Lebih dari 1 Bulan');
        $ordRes->assertSee('ORD-OVERDUE-02');
        $ordRes->assertSee('Tagih WA');
        $ordRes->assertSee('Menunggak', false);
    }
}
