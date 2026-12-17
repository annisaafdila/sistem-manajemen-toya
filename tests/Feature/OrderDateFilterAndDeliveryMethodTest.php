<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\User;
use App\Support\SpreadsheetReportImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class OrderDateFilterAndDeliveryMethodTest extends TestCase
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

    public function test_imported_order_defaults_to_diantar_delivery_method(): void
    {
        $importerReflection = new \ReflectionClass(SpreadsheetReportImporter::class);
        $method = $importerReflection->getMethod('normalizeDeliveryMethod');
        $method->setAccessible(true);

        // When raw string has no explicit pickup text, it should default to 'diantar'
        $result1 = $method->invoke(null, '', 0, 'langsung');
        $this->assertSame('diantar', $result1);

        $result2 = $method->invoke(null, 'diantar kurir', 0, 'langsung');
        $this->assertSame('diantar', $result2);

        // Explicit pickup should still be 'ambil_sendiri'
        $result3 = $method->invoke(null, 'ambil sendiri', 0, 'langsung');
        $this->assertSame('ambil_sendiri', $result3);
    }

    public function test_imported_piutang_order_defaults_to_selesai_status_so_it_does_not_queue_for_courier(): void
    {
        $importerReflection = new \ReflectionClass(SpreadsheetReportImporter::class);
        $method = $importerReflection->getMethod('normalizeStatuses');
        $method->setAccessible(true);

        // When order status is empty and payment is piutang
        [$orderStatus, $payStatus] = $method->invoke(null, '', 'piutang', 'piutang');
        $this->assertSame('selesai', $orderStatus);
        $this->assertSame('belum_dibayar', $payStatus);
    }

    public function test_orders_page_filters_by_custom_date_range(): void
    {
        $customer = Customer::create([
            'customer_code' => 'CU-10999',
            'name' => 'Pak Joko',
            'phone' => '081234567890',
            'address' => 'Jl. Mawar No. 1',
        ]);

        // Order in range
        $orderInRange = Order::create([
            'order_number' => 'ORD-RANGE-01',
            'customer_id' => $customer->id,
            'customer_name' => 'Pak Joko',
            'customer_phone' => '081234567890',
            'address' => 'Jl. Mawar No. 1',
            'delivery_method' => 'diantar',
            'payment_method' => 'tunai',
            'payment_status' => 'lunas',
            'status' => 'selesai',
            'quantity' => 2,
            'qty_isi_ulang' => 2,
            'unit_price' => 7000,
            'total' => 14000,
        ]);
        DB::table('orders')->where('id', $orderInRange->id)->update([
            'created_at' => '2026-08-15 10:00:00',
        ]);

        // Order outside range
        $orderOutside = Order::create([
            'order_number' => 'ORD-RANGE-02',
            'customer_id' => $customer->id,
            'customer_name' => 'Pak Joko',
            'customer_phone' => '081234567890',
            'address' => 'Jl. Mawar No. 1',
            'delivery_method' => 'diantar',
            'payment_method' => 'tunai',
            'payment_status' => 'lunas',
            'status' => 'selesai',
            'quantity' => 1,
            'qty_isi_ulang' => 1,
            'unit_price' => 7000,
            'total' => 7000,
        ]);
        DB::table('orders')->where('id', $orderOutside->id)->update([
            'created_at' => '2026-09-01 10:00:00',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.orders.index', [
            'date_from' => '2026-08-01',
            'date_to' => '2026-08-31',
        ]));

        $response->assertOk();
        $response->assertSee('ORD-RANGE-01');
        $response->assertDontSee('ORD-RANGE-02');
        $response->assertSee('name="date_from"', false);
        $response->assertSee('name="date_to"', false);
    }

    public function test_minimalist_calendar_icons_rendered_across_admin_pages(): void
    {
        // Check /admin/pesanan
        $resOrders = $this->actingAs($this->admin)->get(route('admin.orders.index'));
        $resOrders->assertOk();
        $resOrders->assertSee('Tanggal:', false);
        $resOrders->assertDontSee('📅 Tanggal:');

        // Check /admin/pengeluaran
        $resExpenses = $this->actingAs($this->admin)->get(route('admin.expenses.index'));
        $resExpenses->assertOk();
        $resExpenses->assertSee('Tanggal:', false);
        $resExpenses->assertDontSee('📅 Tanggal:');

        // Check /admin/laporan
        $resReports = $this->actingAs($this->admin)->get(route('admin.reports.index'));
        $resReports->assertOk();
        $resReports->assertSee('Tanggal:', false);
        $resReports->assertDontSee('📅 Tanggal:');
    }
}
