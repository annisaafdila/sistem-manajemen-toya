<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_access_all_operational_and_report_pages(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $routes = [
            route('admin.dashboard'),
            route('admin.kasir.index'),
            route('admin.daily-cash.index'),
            route('admin.orders.index'),
            route('admin.tank-monitoring.index'),
            route('admin.reports.index'),
            route('admin.expenses.index'),
            route('admin.couriers.index'),
            route('admin.couriers.mobile'),
            route('admin.settings.index'),
        ];

        foreach ($routes as $url) {
            $this->actingAs($admin)
                ->get($url)
                ->assertOk();
        }
    }

    public function test_kasir_access_flow_and_sidebar_restrictions(): void
    {
        $kasir = User::factory()->create(['role' => 'kasir']);

        $this->actingAs($kasir)
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.kasir.index'));

        $allowed = [
            route('admin.kasir.index'),
            route('admin.daily-cash.index'),
            route('admin.orders.index'),
            route('admin.customers.index'),
            route('admin.attendance.index'),
        ];

        foreach ($allowed as $url) {
            $this->actingAs($kasir)
                ->get($url)
                ->assertOk();
        }

        $this->actingAs($kasir)
            ->get(route('admin.kasir.index'))
            ->assertSee('Kasir &amp; Tutup Kas', false)
            ->assertSee('Pesanan')
            ->assertSee('Pelanggan')
            ->assertSee('Presensi')
            ->assertDontSee('Monitoring Tangki')
            ->assertDontSee('Pengaturan');

        $forbidden = [
            route('admin.reports.index'),
            route('admin.expenses.index'),
            route('admin.tank-monitoring.index'),
            route('admin.settings.index'),
        ];

        foreach ($forbidden as $url) {
            $this->actingAs($kasir)
                ->get($url)
                ->assertRedirect(route('admin.kasir.index'));
        }
    }

    public function test_staff_courier_access_flow_and_sidebar_restrictions(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);

        $this->actingAs($staff)
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.orders.index'));

        $this->actingAs($staff)
            ->get(route('admin.couriers.index'))
            ->assertRedirect(route('admin.couriers.mobile'));

        $allowed = [
            route('admin.orders.index'),
            route('admin.couriers.mobile'),
            route('admin.attendance.index'),
            route('admin.agents.index'),
        ];

        foreach ($allowed as $url) {
            $this->actingAs($staff)
                ->get($url)
                ->assertOk();
        }

        $this->actingAs($staff)
            ->get(route('admin.orders.index'))
            ->assertOk()
            ->assertDontSee('+ Tambah pesanan')
            ->assertDontSee('Total Pesanan')
            ->assertDontSee('Total Transaksi')
            ->assertDontSee('Total Piutang')
            ->assertDontSee('Ekspor Excel')
            ->assertDontSee('Kirim Kurir');

        $this->actingAs($staff)
            ->post(route('admin.orders.store'), [
                'is_quick_order' => 1,
                'customer_mode' => 'new',
                'customer_name' => 'Ditolak Staf',
                'qty_galon' => 1,
                'unit_price' => 8000,
                'delivery_method' => 'diantar',
                'payment_method' => 'tunai',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->actingAs($staff)
            ->get(route('admin.agents.index'))
            ->assertOk()
            ->assertDontSee('+ Tambah agen')
            ->assertDontSee('+ Pesanan agen')
            ->assertDontSee('Reset agen');

        $this->actingAs($staff)
            ->post(route('admin.agents.store'), [
                'name' => 'Agen Ditolak',
                'phone' => '081234567890',
                'special_price' => 6000,
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->actingAs($staff)
            ->post(route('admin.agents.orders.store'), [
                'agent_id' => 1,
                'qty_isi_ulang' => 10,
                'unit_price' => 6000,
                'delivery_method' => 'diantar',
                'payment_method' => 'tunai',
                'payment_status' => 'lunas',
                'status' => 'selesai',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->actingAs($staff)
            ->get(route('admin.couriers.mobile'))
            ->assertOk()
            ->assertSee('Pengantar')
            ->assertSee('Presensi')
            ->assertSee('Pesanan')
            ->assertSee('Agen')
            ->assertDontSee('Kasir &amp; Tutup Kas', false)
            ->assertDontSee('Pengaturan');

        $forbidden = [
            route('admin.kasir.index'),
            route('admin.daily-cash.index'),
            route('admin.reports.index'),
            route('admin.tank-monitoring.index'),
            route('admin.settings.index'),
        ];

        foreach ($forbidden as $url) {
            $this->actingAs($staff)
                ->get($url)
                ->assertRedirect(route('admin.orders.index'));
        }
    }
}
