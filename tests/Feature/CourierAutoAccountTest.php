<?php

namespace Tests\Feature;

use App\Models\Courier;
use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CourierAutoAccountTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::setValue('stock_water_ready', 100);
    }

    protected function createAdmin(): User
    {
        return User::create([
            'name' => 'Owner TOYA',
            'email' => 'owner.autoacc@toyaplus.id',
            'password' => Hash::make('admin123'),
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    public function test_adding_courier_automatically_creates_login_account_and_isolates_orders_per_courier(): void
    {
        $admin = $this->createAdmin();

        // 1. Tambah Kurir A (tanpa isi email/password -> otomatis dibuatkan)
        $resAsep = $this->actingAs($admin)->post(route('admin.couriers.store'), [
            'name' => 'Asep',
            'role_title' => 'Pengantar',
            'phone' => '081234567801',
        ]);
        $resAsep->assertRedirect(route('admin.couriers.index', ['tab' => 'tim']));
        $resAsep->assertSessionHas('success');

        $asepUser = User::where('email', 'asep@toyaplus.id')->first();
        $this->assertNotNull($asepUser);
        $this->assertSame('Asep', $asepUser->name);
        $this->assertSame('staff', $asepUser->role);
        $this->assertTrue($asepUser->is_active);
        $this->assertTrue(Hash::check('staff123', $asepUser->password));

        // 2. Tambah Kurir B (dengan email & password kustom)
        $resBudi = $this->actingAs($admin)->post(route('admin.couriers.store'), [
            'name' => 'Budi',
            'role_title' => 'Pengantar',
            'email' => 'budi.kurir@toyaplus.id',
            'password' => 'rahasia99',
        ]);
        $resBudi->assertRedirect(route('admin.couriers.index', ['tab' => 'tim']));

        $budiUser = User::where('email', 'budi.kurir@toyaplus.id')->first();
        $this->assertNotNull($budiUser);
        $this->assertSame('Budi', $budiUser->name);
        $this->assertSame('staff', $budiUser->role);
        $this->assertTrue(Hash::check('rahasia99', $budiUser->password));

        // 3. Buat pesanan untuk masing-masing kurir
        Order::create([
            'order_number' => 'TY-AUTO-ASEP',
            'customer_name' => 'Pelanggan Asep',
            'customer_phone' => '081200000001',
            'address' => 'Jl. Asep No. 1',
            'delivery_method' => 'diantar',
            'courier_name' => 'Asep',
            'status' => 'dikonfirmasi',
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

        Order::create([
            'order_number' => 'TY-AUTO-BUDI',
            'customer_name' => 'Pelanggan Budi',
            'customer_phone' => '081200000002',
            'address' => 'Jl. Budi No. 2',
            'delivery_method' => 'diantar',
            'courier_name' => 'Budi',
            'status' => 'dikonfirmasi',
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

        // 4. Login sebagai akun Asep -> langsung melihat pesanan Asep saja
        $asepMobile = $this->actingAs($asepUser)->get(route('admin.couriers.mobile'));
        $asepMobile->assertOk();
        $asepMobile->assertSee('Pelanggan Asep');
        $asepMobile->assertDontSee('Pelanggan Budi');

        // 5. Login sebagai akun Budi -> langsung melihat pesanan Budi saja
        $budiMobile = $this->actingAs($budiUser)->get(route('admin.couriers.mobile'));
        $budiMobile->assertOk();
        $budiMobile->assertSee('Pelanggan Budi');
        $budiMobile->assertDontSee('Pelanggan Asep');

        // 6. Halaman Tim Pengantar menampilkan email akun masing-masing
        $timPage = $this->actingAs($admin)->get(route('admin.couriers.index', ['tab' => 'tim']));
        $timPage->assertOk();
        $timPage->assertSee('asep@toyaplus.id');
        $timPage->assertSee('budi.kurir@toyaplus.id');
    }

    public function test_updating_and_deleting_courier_syncs_linked_user_account(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)->post(route('admin.couriers.store'), [
            'name' => 'Rudi',
            'role_title' => 'Pengantar',
        ])->assertRedirect();

        $courier = Courier::where('name', 'Rudi')->firstOrFail();
        $user = User::where('name', 'Rudi')->firstOrFail();

        $this->actingAs($admin)->put(route('admin.couriers.update', $courier), [
            'name' => 'Rudi Wijaya',
            'role_title' => 'Kasir',
            'phone' => '081233344455',
            'is_active' => '1',
        ])->assertRedirect();

        $user->refresh();
        $this->assertSame('Rudi Wijaya', $user->name);
        $this->assertSame('kasir', $user->role);
        $this->assertTrue($user->is_active);

        $this->actingAs($admin)->delete(route('admin.couriers.destroy', $courier))->assertRedirect();
        $this->assertFalse($user->fresh()->is_active);
    }
}
