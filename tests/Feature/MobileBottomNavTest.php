<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MobileBottomNavTest extends TestCase
{
    use RefreshDatabase;

    protected function createUser(string $role): User
    {
        return User::create([
            'name' => ucfirst($role).' Nav Test',
            'email' => "{$role}.nav@toya.id",
            'password' => Hash::make('password123'),
            'role' => $role,
            'is_active' => true,
        ]);
    }

    public function test_admin_sees_standard_bottom_navigation_items(): void
    {
        $admin = $this->createUser('admin');

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));
        $response->assertOk();

        // Admin melihat 5 tombol sesuai spesifikasi: Kasir, Pengantar, Pesanan, Beranda, Lainnya
        $response->assertSee('id="mobileBottomBar"', false);
        $response->assertSee('Kasir');
        $response->assertSee('Pengantar');
        $response->assertSee('Pesanan');
        $response->assertSee('Beranda');
        $response->assertSee('Lainnya');
    }

    public function test_kasir_sees_allowed_bottom_navigation_items(): void
    {
        $kasir = $this->createUser('kasir');

        $response = $this->actingAs($kasir)->get(route('admin.kasir.index'));
        $response->assertOk();

        // Kasir melihat tautan: Kasir, Pesanan, Pelanggan, Kas Harian, Lainnya
        $response->assertSee('id="mobileBottomBar"', false);
        $response->assertSee('href="'.route('admin.kasir.index').'"', false);
        $response->assertSee('href="'.route('admin.orders.index').'"', false);
        $response->assertSee('href="'.route('admin.customers.index').'"', false);
        $response->assertSee('href="'.route('admin.daily-cash.index').'"', false);
        $response->assertSee('Lainnya');

        // Tidak boleh ada tautan Pengantar di bilah bawah untuk Kasir
        $response->assertDontSee('href="'.route('admin.couriers.index').'"', false);
    }

    public function test_staff_sees_allowed_bottom_navigation_items(): void
    {
        $staff = $this->createUser('staff');

        $response = $this->actingAs($staff)->get(route('admin.orders.index'));
        $response->assertOk();

        // Staf melihat tautan dengan Pengantar di tengah: Pesanan, Agen, Pengantar, Presensi, Lainnya
        $response->assertSee('id="mobileBottomBar"', false);
        $response->assertSeeInOrder([
            'id="mobileBottomBar"',
            'href="'.route('admin.orders.index').'"',
            'href="'.route('admin.agents.index').'"',
            'href="'.route('admin.couriers.index').'"',
            'href="'.route('admin.attendance.index').'"',
            'Lainnya',
        ], false);

        // Tidak boleh ada tautan Kasir di bilah bawah untuk Staf
        $response->assertDontSee('href="'.route('admin.kasir.index').'"', false);
    }

    public function test_manager_sees_allowed_bottom_navigation_items(): void
    {
        $manager = $this->createUser('manager');

        $response = $this->actingAs($manager)->get(route('admin.dashboard'));
        $response->assertOk();

        // Manajemen melihat tautan di bilah bawah: Laporan, Pengantar, Pesanan, Beranda, Lainnya
        $response->assertSee('id="mobileBottomBar"', false);
        $response->assertSee('href="'.route('admin.reports.index').'"', false);
        $response->assertSee('href="'.route('admin.couriers.index').'"', false);
        $response->assertSee('href="'.route('admin.orders.index').'"', false);
        $response->assertSee('href="'.route('admin.dashboard').'"', false);
        $response->assertSee('Lainnya');
    }
}
