<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminOrderSearchPriceTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_search_orders_by_price_query(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        Order::create([
            'order_number' => 'TY-TEST-6000',
            'customer_name' => 'Budi 6000',
            'customer_phone' => '08123456001',
            'service_area' => 'Kota',
            'address' => 'Jl. Mawar',
            'quantity' => 1,
            'qty_isi_ulang' => 1,
            'unit_price' => 6000,
            'total' => 6000,
            'delivery_method' => 'diantar',
            'payment_method' => 'tunai',
            'payment_status' => 'lunas',
            'status' => 'selesai',
        ]);

        Order::create([
            'order_number' => 'TY-TEST-7000',
            'customer_name' => 'Siti 7000',
            'customer_phone' => '08123456002',
            'service_area' => 'Kota',
            'address' => 'Jl. Melati',
            'quantity' => 2,
            'qty_isi_ulang' => 2,
            'unit_price' => 7000,
            'total' => 14000,
            'delivery_method' => 'diantar',
            'payment_method' => 'tunai',
            'payment_status' => 'lunas',
            'status' => 'selesai',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.orders.index', ['q' => '6000']));

        $response->assertOk();
        $response->assertSee('TY-TEST-6000');
        $response->assertDontSee('TY-TEST-7000');
    }

    public function test_can_filter_orders_by_price_param(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        Order::create([
            'order_number' => 'TY-TEST-P6000',
            'customer_name' => 'Joko 6000',
            'customer_phone' => '08123456003',
            'service_area' => 'Kota',
            'address' => 'Jl. Mawar',
            'quantity' => 2,
            'qty_isi_ulang' => 2,
            'unit_price' => 6000,
            'total' => 12000,
            'delivery_method' => 'diantar',
            'payment_method' => 'tunai',
            'payment_status' => 'lunas',
            'status' => 'selesai',
        ]);

        Order::create([
            'order_number' => 'TY-TEST-P7000',
            'customer_name' => 'Dewi 7000',
            'customer_phone' => '08123456004',
            'service_area' => 'Kota',
            'address' => 'Jl. Melati',
            'quantity' => 3,
            'qty_isi_ulang' => 3,
            'unit_price' => 7000,
            'total' => 21000,
            'delivery_method' => 'diantar',
            'payment_method' => 'tunai',
            'payment_status' => 'lunas',
            'status' => 'selesai',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.orders.index', ['price' => '6000']));

        $response->assertOk();
        $response->assertSee('TY-TEST-P6000');
        $response->assertDontSee('TY-TEST-P7000');
    }
}
