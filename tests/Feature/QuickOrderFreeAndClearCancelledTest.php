<?php

namespace Tests\Feature;

use App\Models\GallonLoan;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\User;
use App\Support\AdminBootstrap;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class QuickOrderFreeAndClearCancelledTest extends TestCase
{
    use RefreshDatabase;

    protected function createUserWithRole(string $role): User
    {
        AdminBootstrap::ensureCatalogAndSettings();

        return User::create([
            'name' => ucfirst($role).' TOYA',
            'email' => $role.'_test@toya.id',
            'password' => Hash::make('SecretPass123!'),
            'role' => $role,
            'is_active' => true,
        ]);
    }

    public function test_quick_order_can_be_submitted_as_free_and_appears_in_free_tab(): void
    {
        $owner = $this->createUserWithRole('owner');

        $this->actingAs($owner)
            ->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee('setQuickFreePrice()')
            ->assertSee('id="qckFreePriceBtn"', false);

        $response = $this->actingAs($owner)->post(route('admin.orders.store'), [
            'is_quick_order' => '1',
            'customer_mode' => 'new',
            'customer_name' => 'Pelanggan Gratis Uji',
            'customer_phone' => '081234567890',
            'order_status' => 'selesai',
            'is_free' => '1',
            'qty_galon' => 2,
            'unit_price' => 0,
            'delivery_method' => 'ambil_sendiri',
            'payment_method' => 'piutang',
        ]);

        $response->assertRedirect(route('admin.orders.index'));
        $response->assertSessionHas('success');

        $order = Order::where('customer_name', 'Pelanggan Gratis Uji')->first();
        $this->assertNotNull($order);
        $this->assertSame(0, (int) $order->unit_price);
        $this->assertSame(0, (int) $order->total);
        $this->assertSame(0, (int) $order->paid_amount);
        $this->assertSame('lunas', $order->payment_status);
        $this->assertSame('tunai', $order->payment_method);

        $this->actingAs($owner)
            ->get(route('admin.orders.index', ['status' => 'free']))
            ->assertOk()
            ->assertSee('Pelanggan Gratis Uji')
            ->assertSee('Free (Rp 0)')
            ->assertSee('Gratis');
    }

    public function test_admin_can_clear_all_cancelled_orders_without_affecting_other_statuses(): void
    {
        $owner = $this->createUserWithRole('owner');

        $cancelledOne = Order::create([
            'order_number' => 'TY-20261218-CANC01',
            'customer_name' => 'Batal Satu',
            'customer_phone' => '081111111111',
            'product_type' => 'isi_ulang',
            'quantity' => 1,
            'unit_price' => 8000,
            'total' => 8000,
            'delivery_method' => 'diantar',
            'payment_method' => 'tunai',
            'payment_status' => 'lunas',
            'paid_amount' => 8000,
            'status' => 'dibatalkan',
        ]);

        OrderItem::create([
            'order_id' => $cancelledOne->id,
            'product_code' => 'isi_ulang',
            'product_name' => 'Isi Ulang Air Galon',
            'quantity' => 1,
            'unit_price' => 8000,
            'subtotal' => 8000,
        ]);
        OrderStatusHistory::create([
            'order_id' => $cancelledOne->id,
            'status' => 'dibatalkan',
            'note' => 'Dibatalkan pelanggan',
            'changed_by' => 'Admin',
        ]);
        GallonLoan::create([
            'order_id' => $cancelledOne->id,
            'customer_name' => 'Batal Satu',
            'customer_phone' => '081111111111',
            'quantity_loaned' => 1,
            'quantity_returned' => 0,
            'loan_date' => now()->toDateString(),
            'status' => 'dipinjam',
        ]);

        $cancelledTwo = Order::create([
            'order_number' => 'TY-20261218-CANC02',
            'customer_name' => 'Batal Dua',
            'customer_phone' => '082222222222',
            'product_type' => 'isi_ulang',
            'quantity' => 2,
            'unit_price' => 6000,
            'total' => 12000,
            'delivery_method' => 'diantar',
            'payment_method' => 'cod',
            'payment_status' => 'belum_dibayar',
            'paid_amount' => 0,
            'status' => 'dibatalkan',
        ]);

        $completedOrder = Order::create([
            'order_number' => 'TY-20261218-DONE01',
            'customer_name' => 'Pelanggan Selesai',
            'customer_phone' => '083333333333',
            'product_type' => 'isi_ulang',
            'quantity' => 1,
            'unit_price' => 8000,
            'total' => 8000,
            'delivery_method' => 'ambil_sendiri',
            'payment_method' => 'tunai',
            'payment_status' => 'lunas',
            'paid_amount' => 8000,
            'status' => 'selesai',
        ]);

        $this->actingAs($owner)
            ->get(route('admin.orders.index', ['status' => 'dibatalkan']))
            ->assertOk()
            ->assertSee('Hapus Semua (2)')
            ->assertSee(route('admin.orders.bulk'));

        $response = $this->actingAs($owner)
            ->post(route('admin.orders.bulk'), ['bulk_action' => 'clear_cancelled']);

        $response->assertRedirect(route('admin.orders.index', ['status' => 'dibatalkan']));
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('orders', ['id' => $cancelledOne->id]);
        $this->assertDatabaseMissing('orders', ['id' => $cancelledTwo->id]);
        $this->assertDatabaseMissing('order_items', ['order_id' => $cancelledOne->id]);
        $this->assertDatabaseMissing('order_status_histories', ['order_id' => $cancelledOne->id]);
        $this->assertDatabaseMissing('gallon_loans', ['order_id' => $cancelledOne->id]);
        $this->assertDatabaseHas('orders', ['id' => $completedOrder->id, 'status' => 'selesai']);
    }

    public function test_non_admin_roles_cannot_clear_cancelled_orders(): void
    {
        $cancelled = Order::create([
            'order_number' => 'TY-20261218-CANC99',
            'customer_name' => 'Tetap Ada',
            'customer_phone' => '084444444444',
            'product_type' => 'isi_ulang',
            'quantity' => 1,
            'unit_price' => 8000,
            'total' => 8000,
            'delivery_method' => 'diantar',
            'payment_method' => 'tunai',
            'payment_status' => 'lunas',
            'paid_amount' => 8000,
            'status' => 'dibatalkan',
        ]);

        foreach (['kasir', 'staff', 'manager'] as $role) {
            $user = $this->createUserWithRole($role);

            $this->actingAs($user)
                ->get(route('admin.orders.index', ['status' => 'dibatalkan']))
                ->assertOk()
                ->assertDontSee('clearCancelledOrdersForm');

            $this->actingAs($user)
                ->from(route('admin.orders.index', ['status' => 'dibatalkan']))
                ->post(route('admin.orders.bulk'), ['bulk_action' => 'clear_cancelled'])
                ->assertSessionHas('error');

            $this->assertDatabaseHas('orders', ['id' => $cancelled->id]);
        }
    }
}
