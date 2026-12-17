<?php

namespace Tests\Feature;

use App\Models\Courier;
use App\Models\GallonLoan;
use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CourierMobileModeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::setValue('stock_water_ready', 100);
    }

    protected function createUser(string $role = 'admin'): User
    {
        return User::create([
            'name' => 'Pak Eko Kurir',
            'email' => 'kurir.eko@toya.id',
            'password' => Hash::make('password123'),
            'role' => $role,
            'is_active' => true,
        ]);
    }

    public function test_public_kurir_shortcut_redirects_to_mobile_courier_route(): void
    {
        $response = $this->get('/kurir');
        $response->assertRedirect(route('admin.couriers.mobile'));
    }

    public function test_authenticated_user_can_view_mobile_courier_interface(): void
    {
        $user = $this->createUser('kurir');
        Courier::create([
            'name' => 'Eko',
            'phone' => '081234567890',
            'vehicle' => 'Motor Roda 3',
            'plate_number' => 'R 1234 AB',
            'is_active' => true,
        ]);

        Order::create([
            'order_number' => 'ORD-TEST-001',
            'customer_name' => 'Bu Budi',
            'customer_phone' => '081298765432',
            'address' => 'Jl. Merpati No. 12, Cilacap',
            'delivery_method' => 'diantar',
            'courier_name' => 'Eko',
            'status' => 'diproses',
            'payment_status' => 'belum_dibayar',
            'payment_method' => 'cod',
            'product_type' => 'isi_ulang',
            'qty_isi_ulang' => 2,
            'qty_galon_baru' => 0,
            'quantity' => 2,
            'unit_price' => 8000,
            'shipping_cost' => 0,
            'total' => 16000,
        ]);

        $response = $this->actingAs($user)->get(route('admin.couriers.mobile', ['courier' => 'Eko']));

        $response->assertOk();
        $response->assertSee('MODE KURIR HP');
        $response->assertSee('Bu Budi');
        $response->assertSee('Jl. Merpati No. 12');
        $response->assertSee('Buka Maps');
        $response->assertSee('Kabari via WA');
        $response->assertSee('Selesai Diantar &amp; Terima COD', false);
    }

    public function test_courier_can_complete_delivery_and_collect_cod(): void
    {
        $user = $this->createUser('admin');

        $order = Order::create([
            'order_number' => 'ORD-COD-001',
            'customer_name' => 'Pak Ahmad',
            'customer_phone' => '081345678901',
            'address' => 'Jl. Gatot Subroto No. 45',
            'delivery_method' => 'diantar',
            'courier_name' => 'Eko',
            'status' => 'diproses',
            'payment_status' => 'belum_dibayar',
            'payment_method' => 'cod',
            'product_type' => 'isi_ulang',
            'qty_isi_ulang' => 3,
            'qty_galon_baru' => 0,
            'quantity' => 3,
            'unit_price' => 8000,
            'shipping_cost' => 0,
            'total' => 24000,
        ]);

        $response = $this->actingAs($user)->post(route('admin.couriers.mobile.complete', $order), [
            'courier_name' => 'Eko',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $order->refresh();
        $this->assertEquals('selesai', $order->status);
        $this->assertEquals('lunas', $order->payment_status);
        $this->assertNotNull($order->completed_at);
        $this->assertEquals(97, (int) Setting::getValue('stock_water_ready')); // 100 - 3 gallons
    }

    public function test_courier_sees_borrowed_gallon_warning_and_can_record_loan_on_complete(): void
    {
        $user = $this->createUser('kurir');
        Setting::setValue('stock_empty_gallons', 50);

        GallonLoan::create([
            'customer_name' => 'Pak Joko',
            'customer_phone' => '08122334455',
            'quantity_loaned' => 2,
            'quantity_returned' => 0,
            'loan_date' => now()->toDateString(),
            'status' => 'dipinjam',
        ]);

        $order = Order::create([
            'order_number' => 'ORD-LOAN-001',
            'customer_name' => 'Pak Joko',
            'customer_phone' => '08122334455',
            'address' => 'Jl. Kenanga No. 10',
            'delivery_method' => 'diantar',
            'courier_name' => 'Eko',
            'status' => 'diproses',
            'payment_status' => 'belum_dibayar',
            'payment_method' => 'cod',
            'product_type' => 'isi_ulang',
            'qty_isi_ulang' => 1,
            'qty_galon_baru' => 0,
            'quantity' => 1,
            'unit_price' => 8000,
            'shipping_cost' => 0,
            'total' => 8000,
        ]);

        // Cek peringatan muncul di layar HP kurir
        $responseView = $this->actingAs($user)->get(route('admin.couriers.mobile', ['courier' => 'Eko']));
        $responseView->assertOk();
        $responseView->assertSee('Pelanggan meminjam 2 galon kosong!');

        // Kurir selesaikan pengantaran dan catat 1 galon pinjam lagi karena pelanggan belum tukar
        $responseComplete = $this->actingAs($user)->post(route('admin.couriers.mobile.complete', $order), [
            'courier_name' => 'Eko',
            'loan_gallon' => 1,
            'loan_quantity' => 1,
        ]);

        $responseComplete->assertRedirect();
        $this->assertEquals(49, (int) Setting::getValue('stock_empty_gallons')); // 50 - 1
        $this->assertEquals(2, GallonLoan::where('customer_phone', '08122334455')->count());

        // Kurir mencatat pengembalian 2 galon kosong dari pelanggan di lapangan
        $responseReturn = $this->actingAs($user)->post(route('admin.couriers.mobile.return-loan'), [
            'customer_phone' => '08122334455',
            'return_qty' => 2,
        ]);

        $responseReturn->assertRedirect();
        $responseReturn->assertSessionHas('success');
        $this->assertEquals(51, (int) Setting::getValue('stock_empty_gallons')); // 49 + 2
    }
}
