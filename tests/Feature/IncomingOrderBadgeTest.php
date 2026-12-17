<?php

namespace Tests\Feature;

use App\Models\Courier;
use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class IncomingOrderBadgeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::setValue('stock_water_ready', 100);
    }

    protected function createUser(string $role, string $email): User
    {
        return User::create([
            'name' => ucfirst($role).' Uji',
            'email' => $email,
            'password' => Hash::make('password123'),
            'role' => $role,
            'is_active' => true,
        ]);
    }

    public function test_incoming_delivery_order_displays_badge_on_pesanan_and_pengantar_for_all_roles(): void
    {
        $admin = $this->createUser('admin', 'admin.badge@toya.id');
        $staff = $this->createUser('staff', 'staff.badge@toya.id');
        $kasir = $this->createUser('kasir', 'kasir.badge@toya.id');
        $manager = $this->createUser('manager', 'manager.badge@toya.id');

        Courier::create(['name' => 'Eko', 'role' => 'pengantar', 'is_active' => true]);
        Courier::create(['name' => 'Asep', 'role' => 'pengantar', 'is_active' => true]);

        $order = Order::create([
            'order_number' => 'TY-BADGE-001',
            'customer_name' => 'Pelanggan Notif',
            'customer_phone' => '081234567801',
            'address' => 'Jl. Sudirman No. 1',
            'delivery_method' => 'diantar',
            'courier_name' => null,
            'status' => 'menunggu_konfirmasi',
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

        // Admin & Manager melihat badge pada Pesanan dan Pengantar
        foreach ([$admin, $manager] as $roleUser) {
            $res = $this->actingAs($roleUser)->get(route('admin.orders.index'));
            $res->assertOk();
            $res->assertSee('<span class="sidebar-badge">1</span>', false);
            $res->assertSee('<span class="sidebar-badge" style="background:#0284c7;">1</span>', false);
            $res->assertSee('<span class="mbb-badge">1</span>', false);
        }

        // Staff melihat badge pada Pengantar maupun Pesanan (sidebar + bottom bar)
        $staffRes = $this->actingAs($staff)->get(route('admin.orders.index'));
        $staffRes->assertOk();
        $staffRes->assertSee('<span class="sidebar-badge">1</span>', false);
        $staffRes->assertSee('<span class="sidebar-badge" style="background:#0284c7;">1</span>', false);
        $staffRes->assertSee('<span class="mbb-badge">1</span>', false);
        $staffRes->assertSee('<span class="mbb-badge" style="background:#0284c7;">1</span>', false);

        // Kasir melihat badge pada Pesanan (sidebar + bottom bar)
        $kasirRes = $this->actingAs($kasir)->get(route('admin.orders.index'));
        $kasirRes->assertOk();
        $kasirRes->assertSee('<span class="sidebar-badge">1</span>', false);
        $kasirRes->assertSee('<span class="mbb-badge">1</span>', false);

        // Setelah Admin menerima pesanan dan menugaskan Eko:
        // - Badge menunggu konfirmasi di Pesanan hilang (0)
        // - Badge Pengantar tetap 1 sampai pesanan selesai diantar, dan pill Eko di Mode HP Kurir menampilkan 1
        $this->actingAs($admin)->post(route('admin.orders.accept', $order), [
            'courier_name' => 'Eko',
        ])->assertRedirect();

        session()->forget(['success', 'error', 'warning']);

        $mobileRes = $this->actingAs($admin)->get(route('admin.couriers.mobile'));
        $mobileRes->assertOk();
        $mobileRes->assertDontSee('<span class="sidebar-badge">1</span>', false);
        $mobileRes->assertSee('<span class="sidebar-badge" style="background:#0284c7;">1</span>', false);
        $mobileRes->assertSee('<span class="pill-badge">1</span>', false);

        // Setelah selesai diantar, seluruh badge kembali 0
        $this->actingAs($admin)->post(route('admin.couriers.mobile.complete', $order), [
            'courier_name' => 'Eko',
        ])->assertRedirect();

        $afterComplete = $this->actingAs($admin)->get(route('admin.couriers.mobile'));
        $afterComplete->assertOk();
        $afterComplete->assertDontSee('<span class="sidebar-badge" style="background:#0284c7;">1</span>', false);
        $afterComplete->assertDontSee('<span class="pill-badge">1</span>', false);
    }
}
