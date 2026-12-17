<?php

namespace Tests\Feature;

use App\Models\Agent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAgentOrderStoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_store_agent_order(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $agent = Agent::create([
            'name' => 'Warung Sumber Rejeki',
            'phone' => '081234567890',
            'service_area' => 'Dusun 1',
            'special_price' => 6000,
            'monthly_gallons' => 0,
            'debt' => 0,
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->post(route('admin.agents.orders.store'), [
            'agent_id' => $agent->id,
            'qty_isi_ulang' => 15,
            'qty_galon_baru' => 0,
            'unit_price' => 6000,
            'delivery_method' => 'diantar',
            'courier_name' => 'Kurir A',
            'payment_method' => 'tunai',
            'payment_status' => 'lunas',
            'status' => 'selesai',
            'order_date' => now()->toDateString(),
            'notes' => 'Pesanan rutin mingguan',
        ]);

        $response->assertRedirect(route('admin.agents.index', ['tab' => 'pesanan']));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('orders', [
            'customer_name' => 'Warung Sumber Rejeki',
            'customer_phone' => '081234567890',
            'qty_isi_ulang' => 15,
            'unit_price' => 6000,
            'total' => 90000,
            'payment_status' => 'lunas',
            'status' => 'selesai',
        ]);

        $agent->refresh();
        $this->assertEquals(15, $agent->monthly_gallons);
    }
}
