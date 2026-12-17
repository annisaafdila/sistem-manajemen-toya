<?php

namespace Tests\Feature;

use App\Models\Agent;
use App\Models\Customer;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgentCustomerAndOrderActionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_agent_customers_tab_displays_detail_edit_and_delete_actions(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $customer = Customer::create([
            'customer_code' => 'CU-10099',
            'name' => 'Warung Mitra Sejahtera Agen',
            'phone' => '081234567899',
            'service_area' => 'Dusun 1',
            'special_notes' => 'Agen (Harga khusus Rp 6.000)',
            'address' => 'Jl. Mawar No. 12',
            'total_orders' => 5,
            'total_spent' => 30000,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.agents.index', ['tab' => 'pelanggan']));

        $response->assertStatus(200);
        $response->assertSee('Warung Mitra Sejahtera Agen');
        $response->assertSee('CU-10099');
        // Tombol aksi
        $response->assertSee('openEditCustomerModal', false);
        $response->assertSee('confirmDeleteCustomer', false);
        $response->assertSee(route('admin.customers.destroy', $customer), false);
    }

    public function test_agent_orders_tab_displays_nota_detail_edit_and_delete_actions(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $agent = Agent::create([
            'name' => 'Agen Banjaran',
            'phone' => '082222222222',
            'service_area' => 'Cilacap Kota',
            'special_price' => 6000,
            'status' => 'aktif',
        ]);

        $order = Order::create([
            'order_number' => 'TY-20261130-AG001',
            'customer_name' => 'Agen Banjaran',
            'customer_phone' => '082222222222',
            'product_type' => 'isi_ulang',
            'quantity' => 10,
            'qty_isi_ulang' => 10,
            'qty_galon_baru' => 0,
            'unit_price' => 6000,
            'total' => 60000,
            'payment_method' => 'tunai',
            'payment_status' => 'lunas',
            'delivery_method' => 'diantar',
            'status' => 'selesai',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.agents.index', ['tab' => 'pesanan']));

        $response->assertStatus(200);
        $response->assertSee('TY-20261130-AG001');
        // 1. Nota
        $response->assertSee(route('admin.orders.print-invoice', ['order' => $order->id, 'format' => 'thermal58']), false);
        // 2. Detail
        $response->assertSee(route('admin.orders.show', $order), false);
        // 3. Edit (Pensil)
        $response->assertSee('openEditOrderModal', false);
        // 4. Hapus (Tong Sampah)
        $response->assertSee('confirmDeleteOrder', false);
        $response->assertSee(route('admin.orders.destroy', $order), false);
    }

    public function test_agent_order_can_be_updated_with_custom_unit_price(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $order = Order::create([
            'order_number' => 'TY-20261130-AG002',
            'customer_name' => 'Agen Banjaran',
            'customer_phone' => '082222222222',
            'product_type' => 'isi_ulang',
            'quantity' => 10,
            'qty_isi_ulang' => 10,
            'qty_galon_baru' => 0,
            'unit_price' => 6000,
            'total' => 60000,
            'payment_method' => 'tunai',
            'payment_status' => 'lunas',
            'delivery_method' => 'diantar',
            'status' => 'selesai',
        ]);

        $response = $this->actingAs($admin)->put(route('admin.orders.update', $order), [
            'customer_name' => 'Agen Banjaran Toko Baru',
            'customer_phone' => '082222222222',
            'qty_isi_ulang' => 15,
            'qty_galon_baru' => 0,
            'unit_price' => 5500,
            'delivery_method' => 'diantar',
            'payment_method' => 'tunai',
            'payment_status' => 'lunas',
            'status' => 'selesai',
        ]);

        $response->assertRedirect();

        $order->refresh();
        $this->assertEquals('Agen Banjaran Toko Baru', $order->customer_name);
        $this->assertEquals(15, $order->qty_isi_ulang);
        $this->assertEquals(5500, $order->unit_price);
        $this->assertEquals(82500, $order->total); // 15 * 5500
    }
}
