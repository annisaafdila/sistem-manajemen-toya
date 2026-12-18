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

        // 6. Halaman Tim Pengantar menampilkan email akun masing-masing + tombol Kelola Akun
        $timPage = $this->actingAs($admin)->get(route('admin.couriers.index', ['tab' => 'tim']));
        $timPage->assertOk();
        $timPage->assertSee('asep@toyaplus.id');
        $timPage->assertSee('budi.kurir@toyaplus.id');
        $timPage->assertSee('Kelola Akun');
        $timPage->assertSee(route('admin.couriers.mobile', ['courier' => 'Asep']), false);
        $timPage->assertSee(route('admin.couriers.mobile', ['courier' => 'Budi']), false);

        // Mode HP Kurir menampilkan tombol arah langsung ke Asep, Budi, dan pengantar tambahan baru
        $mobilePage = $this->actingAs($admin)->get(route('admin.couriers.mobile'));
        $mobilePage->assertOk();
        $mobilePage->assertSee(route('admin.couriers.mobile', ['courier' => 'Asep']), false);
        $mobilePage->assertSee(route('admin.couriers.mobile', ['courier' => 'Budi']), false);

        // 7. Halaman Pengaturan > Akun Pengguna menampilkan kedua akun dan dropdown header menampilkan Pengantar 1 & 2
        $settingsAkunPage = $this->actingAs($admin)->get(route('admin.settings.index', ['tab' => 'akun']));
        $settingsAkunPage->assertOk();
        $settingsAkunPage->assertSee('asep@toyaplus.id');
        $settingsAkunPage->assertSee('budi.kurir@toyaplus.id');
        $settingsAkunPage->assertSee('Ganti ke Pengantar 1 (Asep)');
        $settingsAkunPage->assertSee('Ganti ke Pengantar 2 (Budi)');

        // 8. Admin dapat langsung beralih dari dropdown header ke Pengantar 1 (Asep) lalu ke Pengantar 2 (Budi)
        $switchToAsep = $this->actingAs($admin)->post(route('admin.switch-role'), [
            'target_role' => 'user:'.$asepUser->id,
        ]);
        $switchToAsep->assertRedirect(route('admin.couriers.mobile'));
        $this->assertSame($asepUser->id, auth()->id());

        $switchToBudi = $this->actingAs($asepUser)->post(route('admin.switch-role'), [
            'target_role' => 'user:'.$budiUser->id,
        ]);
        $switchToBudi->assertRedirect(route('admin.couriers.mobile'));
        $this->assertSame($budiUser->id, auth()->id());

        // Kembali ke Admin utama
        $switchBackAdmin = $this->actingAs($budiUser)->post(route('admin.switch-role'), [
            'target_role' => 'owner',
        ]);
        $switchBackAdmin->assertRedirect(route('admin.dashboard'));
        $this->assertSame($admin->id, auth()->id());

        // 9. Tambah akun Staff/Pengantar dari Pengaturan > Akun Pengguna otomatis menambahkannya ke Pengantar
        $this->actingAs($admin)->post(route('admin.settings.users.store'), [
            'name' => 'Cahyo',
            'email' => 'cahyo@toyaplus.id',
            'role' => 'staff',
            'password' => 'cahyo123',
        ])->assertRedirect();

        $this->assertDatabaseHas('couriers', [
            'name' => 'Cahyo',
            'role_title' => 'Pengantar',
            'is_active' => true,
        ]);

        $afterCahyoPage = $this->actingAs($admin)->get(route('admin.settings.index', ['tab' => 'akun']));
        $afterCahyoPage->assertOk();
        $afterCahyoPage->assertSee('Ganti ke Pengantar 3 (Cahyo)');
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

        // Jika ada kurir lama (mis. Abcd) yang belum memiliki akun login,
        // membuka halaman Pengaturan > Akun atau Tim Pengantar langsung otomatis membuatkan akunnya
        Courier::create([
            'name' => 'Abcd',
            'role_title' => 'Pengantar',
            'phone' => '085678900000',
            'is_active' => true,
        ]);

        $settingsAfterAbcd = $this->actingAs($admin)->get(route('admin.settings.index', ['tab' => 'akun']));
        $settingsAfterAbcd->assertOk();
        $settingsAfterAbcd->assertSee('abcd@toyaplus.id');
        $settingsAfterAbcd->assertSee('Ganti ke Pengantar 1 (Abcd)');

        $this->assertDatabaseHas('users', [
            'name' => 'Abcd',
            'email' => 'abcd@toyaplus.id',
            'role' => 'staff',
            'is_active' => true,
        ]);
    }
}
