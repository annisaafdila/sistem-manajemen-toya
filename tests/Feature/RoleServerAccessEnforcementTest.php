<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RoleServerAccessEnforcementTest extends TestCase
{
    use RefreshDatabase;

    protected function createUser(string $role): User
    {
        return User::create([
            'name' => ucfirst($role).' Test',
            'email' => "{$role}.enforce@toya.id",
            'password' => Hash::make('password123'),
            'role' => $role,
            'is_active' => true,
        ]);
    }

    public function test_kasir_can_access_allowed_routes_and_dashboard_redirects_to_kasir(): void
    {
        $kasir = $this->createUser('kasir');

        // Buka kasir -> OK
        $resKasir = $this->actingAs($kasir)->get(route('admin.kasir.index'));
        $resKasir->assertOk();

        // Buka pesanan -> OK
        $resPesanan = $this->actingAs($kasir)->get(route('admin.orders.index'));
        $resPesanan->assertOk();

        // Buka pelanggan -> OK
        $resPelanggan = $this->actingAs($kasir)->get(route('admin.customers.index'));
        $resPelanggan->assertOk();

        // Buka kas harian -> OK
        $resKasHarian = $this->actingAs($kasir)->get(route('admin.daily-cash.index'));
        $resKasHarian->assertOk();

        // Buka dashboard -> otomatis dialihkan ke kasir
        $resDash = $this->actingAs($kasir)->get(route('admin.dashboard'));
        $resDash->assertRedirect(route('admin.kasir.index'));
    }

    public function test_kasir_is_blocked_from_forbidden_routes_via_direct_url(): void
    {
        $kasir = $this->createUser('kasir');

        // 1. Coba buka Laporan Keuangan
        $resLaporan = $this->actingAs($kasir)->get(route('admin.reports.index'));
        $resLaporan->assertRedirect(route('admin.kasir.index'));
        $resLaporan->assertSessionHas('error');

        // 2. Coba buka Pengeluaran
        $resPengeluaran = $this->actingAs($kasir)->get(route('admin.expenses.index'));
        $resPengeluaran->assertRedirect(route('admin.kasir.index'));
        $resPengeluaran->assertSessionHas('error');

        // 3. Coba buka Pengantar
        $resPengantar = $this->actingAs($kasir)->get(route('admin.couriers.index'));
        $resPengantar->assertRedirect(route('admin.kasir.index'));
        $resPengantar->assertSessionHas('error');

        // 4. Coba buka Agen TOYA
        $resAgen = $this->actingAs($kasir)->get(route('admin.agents.index'));
        $resAgen->assertRedirect(route('admin.kasir.index'));
        $resAgen->assertSessionHas('error');

        // 5. Cek akses Logbook untuk Kasir (Sekarang diizinkan)
        $resLogbook = $this->actingAs($kasir)->get(route('admin.logbook.index'));
        $resLogbook->assertOk();

        // 6. Coba buka Impor/Ekspor
        $resImpor = $this->actingAs($kasir)->get(route('admin.import-export.index'));
        $resImpor->assertRedirect(route('admin.kasir.index'));
        $resImpor->assertSessionHas('error');

        // 7. Coba buka via JSON request -> HTTP 403
        $resJson = $this->actingAs($kasir)->getJson(route('admin.reports.index'));
        $resJson->assertStatus(403);

        // Verifikasi percobaan ilegal dicatat di activity_logs
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'keamanan',
            'action' => 'Akses Ilegal Ditolak',
        ]);
    }

    public function test_staf_can_access_allowed_routes_and_dashboard_redirects_to_orders(): void
    {
        $staf = $this->createUser('staff');

        // Buka pesanan -> OK
        $resPesanan = $this->actingAs($staf)->get(route('admin.orders.index'));
        $resPesanan->assertOk();

        // Buka pelanggan -> OK
        $resPelanggan = $this->actingAs($staf)->get(route('admin.customers.index'));
        $resPelanggan->assertOk();

        // Buka agen -> OK
        $resAgen = $this->actingAs($staf)->get(route('admin.agents.index'));
        $resAgen->assertOk();

        // Buka pengantar -> OK
        $resPengantar = $this->actingAs($staf)->get(route('admin.couriers.index'));
        $resPengantar->assertOk();

        // Buka logbook -> OK
        $resLogbook = $this->actingAs($staf)->get(route('admin.logbook.index'));
        $resLogbook->assertOk();

        // Buka kas harian -> OK
        $resKasHarian = $this->actingAs($staf)->get(route('admin.daily-cash.index'));
        $resKasHarian->assertOk();

        // Buka dashboard -> otomatis dialihkan ke pesanan
        $resDash = $this->actingAs($staf)->get(route('admin.dashboard'));
        $resDash->assertRedirect(route('admin.orders.index'));
    }

    public function test_staf_is_blocked_from_forbidden_routes_via_direct_url(): void
    {
        $staf = $this->createUser('staff');

        // 1. Coba buka Laporan Keuangan
        $resLaporan = $this->actingAs($staf)->get(route('admin.reports.index'));
        $resLaporan->assertRedirect(route('admin.orders.index'));
        $resLaporan->assertSessionHas('error');

        // 2. Coba buka Pengeluaran
        $resPengeluaran = $this->actingAs($staf)->get(route('admin.expenses.index'));
        $resPengeluaran->assertRedirect(route('admin.orders.index'));
        $resPengeluaran->assertSessionHas('error');

        // 3. Coba buka Kasir POS
        $resKasir = $this->actingAs($staf)->get(route('admin.kasir.index'));
        $resKasir->assertRedirect(route('admin.orders.index'));
        $resKasir->assertSessionHas('error');

        // 4. Coba buka Impor/Ekspor
        $resImpor = $this->actingAs($staf)->get(route('admin.import-export.index'));
        $resImpor->assertRedirect(route('admin.orders.index'));
        $resImpor->assertSessionHas('error');
    }

    public function test_manager_is_blocked_from_kasir_pos(): void
    {
        $manager = $this->createUser('manager');

        $resKasir = $this->actingAs($manager)->get(route('admin.kasir.index'));
        $resKasir->assertRedirect(route('admin.dashboard'));
        $resKasir->assertSessionHas('error');
    }

    public function test_staff_can_create_order_but_cannot_edit_or_delete_order(): void
    {
        $staf = $this->createUser('staff');

        // 1. Staf can create quick order
        $resStore = $this->actingAs($staf)->post(route('admin.orders.store'), [
            'is_quick_order' => 1,
            'customer_mode' => 'new',
            'customer_name' => 'Pelanggan Staf Baru',
            'customer_phone' => '081234567899',
            'qty_galon' => 1,
            'unit_price' => 7000,
            'delivery_method' => 'diantar',
            'courier_name' => 'Dedi',
            'payment_method' => 'tunai',
        ]);
        $resStore->assertSessionDoesntHaveErrors();
        $this->assertDatabaseHas('orders', ['customer_name' => 'Pelanggan Staf Baru']);

        $order = Order::where('customer_name', 'Pelanggan Staf Baru')->firstOrFail();

        // 2. Staf CANNOT update order
        $resUpdate = $this->actingAs($staf)->put(route('admin.orders.update', $order), [
            'customer_name' => 'Nama Diubah Staf',
            'customer_phone' => '081234567899',
            'qty_isi_ulang' => 1,
            'qty_galon_baru' => 0,
            'delivery_method' => 'diantar',
            'payment_method' => 'tunai',
        ]);
        $resUpdate->assertSessionHas('error');
        $this->assertSame('Pelanggan Staf Baru', $order->fresh()->customer_name);

        // 3. Staf CANNOT update quick status
        $resStatus = $this->actingAs($staf)->post(route('admin.orders.quick-status', $order), [
            'status' => 'diproses',
        ]);
        $resStatus->assertSessionHas('error');

        // 4. Staf CANNOT update payment
        $resPayment = $this->actingAs($staf)->post(route('admin.orders.payment', $order), [
            'payment_status' => 'lunas',
            'payment_method' => 'tunai',
        ]);
        $resPayment->assertSessionHas('error');

        // 5. Staf CANNOT delete order
        $resDelete = $this->actingAs($staf)->delete(route('admin.orders.destroy', $order));
        $resDelete->assertSessionHas('error');
        $this->assertDatabaseHas('orders', ['id' => $order->id]);
    }

    public function test_kasir_can_create_and_edit_order_but_cannot_delete_order(): void
    {
        $kasir = $this->createUser('kasir');

        // 1. Kasir can create order
        $resStore = $this->actingAs($kasir)->post(route('admin.orders.store'), [
            'is_quick_order' => 1,
            'customer_mode' => 'new',
            'customer_name' => 'Pelanggan Kasir Depot',
            'customer_phone' => '081234567888',
            'qty_galon' => 2,
            'unit_price' => 7000,
            'delivery_method' => 'ambil_sendiri',
            'payment_method' => 'tunai',
        ]);
        $resStore->assertSessionDoesntHaveErrors();
        $order = Order::where('customer_name', 'Pelanggan Kasir Depot')->firstOrFail();

        // 2. Kasir CAN update order
        $resUpdate = $this->actingAs($kasir)->put(route('admin.orders.update', $order), [
            'customer_name' => 'Pelanggan Kasir Diedit',
            'customer_phone' => '081234567888',
            'qty_isi_ulang' => 2,
            'qty_galon_baru' => 0,
            'delivery_method' => 'ambil_sendiri',
            'payment_method' => 'tunai',
        ]);
        $resUpdate->assertSessionHas('success');
        $this->assertSame('Pelanggan Kasir Diedit', $order->fresh()->customer_name);

        // 3. Kasir CAN delete? NO, Kasir CANNOT delete order
        $resDelete = $this->actingAs($kasir)->delete(route('admin.orders.destroy', $order));
        $resDelete->assertSessionHas('error');
        $this->assertDatabaseHas('orders', ['id' => $order->id]);
    }

    public function test_admin_can_create_edit_and_delete_order(): void
    {
        $admin = $this->createUser('admin');

        // 1. Admin can create order
        $this->actingAs($admin)->post(route('admin.orders.store'), [
            'is_quick_order' => 1,
            'customer_mode' => 'new',
            'customer_name' => 'Pelanggan Admin',
            'customer_phone' => '081234567777',
            'qty_galon' => 1,
            'unit_price' => 7000,
            'delivery_method' => 'ambil_sendiri',
            'payment_method' => 'tunai',
        ]);
        $order = Order::where('customer_name', 'Pelanggan Admin')->firstOrFail();

        // 2. Admin can edit order
        $resUpdate = $this->actingAs($admin)->put(route('admin.orders.update', $order), [
            'customer_name' => 'Pelanggan Admin Edit',
            'customer_phone' => '081234567777',
            'qty_isi_ulang' => 1,
            'qty_galon_baru' => 0,
            'delivery_method' => 'ambil_sendiri',
            'payment_method' => 'tunai',
        ]);
        $resUpdate->assertSessionHas('success');
        $this->assertSame('Pelanggan Admin Edit', $order->fresh()->customer_name);

        // 3. Admin can delete order
        $resDelete = $this->actingAs($admin)->delete(route('admin.orders.destroy', $order));
        $resDelete->assertSessionHas('success');
        $this->assertDatabaseMissing('orders', ['id' => $order->id]);
    }
}
