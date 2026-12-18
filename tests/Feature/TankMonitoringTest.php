<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\TankRefill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TankMonitoringTest extends TestCase
{
    use RefreshDatabase;

    public function test_tank_monitoring_calculates_gallon_production_between_refill_dates(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        // Isi tangki tgl 1 Okt & tgl 15 Okt
        TankRefill::create([
            'refill_date' => '2026-10-01',
            'tank_volume_liters' => 5000,
            'cost' => 550000,
            'notes' => 'Tangki awal Oktober',
        ]);
        TankRefill::create([
            'refill_date' => '2026-10-15',
            'tank_volume_liters' => 5000,
            'cost' => 550000,
            'notes' => 'Tangki pertengahan Oktober',
        ]);

        // Penjualan tgl 3 Okt (10 galon) & tgl 12 Okt (15 galon) => masuk Tangki #1 (total 25 galon)
        $o1 = Order::create([
            'order_number' => 'ORD-TANK-01',
            'customer_name' => 'Bu Rina',
            'customer_phone' => '6281200000001',
            'delivery_method' => 'diantar',
            'product_type' => 'isi_ulang',
            'qty_isi_ulang' => 10,
            'qty_galon_baru' => 0,
            'quantity' => 10,
            'unit_price' => 7000,
            'shipping_cost' => 0,
            'total' => 70000,
            'payment_method' => 'tunai',
            'payment_status' => 'lunas',
            'status' => 'selesai',
        ]);
        Order::where('id', $o1->id)->update(['created_at' => '2026-10-03 10:00:00']);

        $o2 = Order::create([
            'order_number' => 'ORD-TANK-02',
            'customer_name' => 'Pak Budi',
            'customer_phone' => '6281200000002',
            'delivery_method' => 'diantar',
            'product_type' => 'isi_ulang',
            'qty_isi_ulang' => 15,
            'qty_galon_baru' => 0,
            'quantity' => 15,
            'unit_price' => 8000,
            'shipping_cost' => 0,
            'total' => 120000,
            'payment_method' => 'tunai',
            'payment_status' => 'lunas',
            'status' => 'selesai',
        ]);
        Order::where('id', $o2->id)->update(['created_at' => '2026-10-12 10:00:00']);

        // Penjualan tgl 16 Okt (30 galon) => masuk Tangki #2
        $o3 = Order::create([
            'order_number' => 'ORD-TANK-03',
            'customer_name' => 'Warung Jaya',
            'customer_phone' => '6281200000003',
            'delivery_method' => 'diantar',
            'product_type' => 'isi_ulang',
            'qty_isi_ulang' => 30,
            'qty_galon_baru' => 0,
            'quantity' => 30,
            'unit_price' => 7000,
            'shipping_cost' => 0,
            'total' => 210000,
            'payment_method' => 'tunai',
            'payment_status' => 'lunas',
            'status' => 'selesai',
        ]);
        Order::where('id', $o3->id)->update(['created_at' => '2026-10-16 10:00:00']);

        $response = $this->actingAs($admin)->get(route('admin.tank-monitoring.index'));

        $response->assertOk();
        $response->assertSee('Monitoring Tangki');
        $response->assertSee('Tangki 1');
        $response->assertSee('Tangki 2');
        $response->assertDontSee('Tangki #');
        $response->assertSee('25');
        $response->assertSee('30');
        $response->assertSee('Rp 190.000');
        $response->assertSee('Rp 210.000');
    }

    public function test_admin_can_create_tank_refill_and_auto_record_expense(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->post(route('admin.tank-monitoring.store'), [
            'refill_date' => '2026-11-01',
            'tank_volume_liters' => 6000,
            'cost' => 600000,
            'supplier_name' => 'Sumber Air Gunung',
            'notes' => 'Pengisian pagi',
            'also_record_expense' => '1',
        ]);

        $response->assertRedirect(route('admin.tank-monitoring.index'));
        $this->assertDatabaseHas('tank_refills', [
            'tank_volume_liters' => 6000,
            'cost' => 600000,
            'supplier_name' => 'Sumber Air Gunung',
        ]);
        $this->assertDatabaseHas('expenses', [
            'category' => 'isi_ulang_tangki',
            'amount' => 600000,
        ]);
    }
}
