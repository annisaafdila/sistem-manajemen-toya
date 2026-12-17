<?php

namespace Tests\Feature;

use App\Models\DailyCashClosure;
use App\Models\Expense;
use App\Models\Income;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DailyCashClosureTest extends TestCase
{
    use RefreshDatabase;

    public function test_daily_cash_page_can_be_rendered(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
            'is_active' => true,
        ]);

        $response = $this->actingAs($owner)->get(route('admin.daily-cash.index'));

        $response->assertStatus(200);
        $response->assertSee('Kas Harian &amp; Tutup Kas Fisik', false);
        $response->assertSee('Uang Tunai Seharusnya di Laci');
    }

    public function test_cashier_can_close_daily_cash_with_correct_balance(): void
    {
        $kasir = User::factory()->create([
            'role' => 'kasir',
            'name' => 'Rini Kasir',
            'is_active' => true,
        ]);

        $today = now()->toDateString();

        // Buat pesanan tunai Rp 16.000
        Order::create([
            'order_number' => 'TY-TEST-0001',
            'customer_name' => 'Pak Budi',
            'customer_phone' => '08123456789',
            'product_type' => 'isi_ulang',
            'quantity' => 2,
            'unit_price' => 8000,
            'shipping_cost' => 0,
            'total' => 16000,
            'delivery_method' => 'ambil_sendiri',
            'payment_method' => 'tunai',
            'payment_status' => 'lunas',
            'status' => 'selesai',
            'created_at' => now(),
        ]);

        // Buat pengeluaran tunai Rp 2.000
        Expense::create([
            'category' => 'lainnya',
            'description' => 'Beli lakban',
            'amount' => 2000,
            'payment_method' => 'tunai',
            'expense_date' => $today,
            'created_by' => 'Rini Kasir',
        ]);

        // Buat pemasukan lain tunai Rp 1.000
        Income::create([
            'category' => 'tutup_segel',
            'description' => 'Jual tutup galon',
            'amount' => 1000,
            'payment_method' => 'tunai',
            'income_date' => $today,
            'created_by' => 'Rini Kasir',
        ]);

        // Uang seharusnya = 16.000 + 1.000 - 2.000 = 15.000
        $response = $this->actingAs($kasir)->post(route('admin.daily-cash.close'), [
            'closure_date' => $today,
            'counted_amount' => 15000,
            'notes' => 'Uang laci pas',
        ]);

        $response->assertRedirect(route('admin.daily-cash.index', ['date' => $today]));
        $response->assertSessionHas('success');

        $closure = DailyCashClosure::where('closed_by', 'Rini Kasir')->first();
        $this->assertNotNull($closure);
        $this->assertEquals(15000, $closure->expected_amount);
        $this->assertEquals(15000, $closure->counted_amount);
        $this->assertEquals(0, $closure->difference_amount);
        $this->assertEquals('pas', $closure->status);
        $this->assertTrue($closure->is_locked);
    }

    public function test_cashier_can_close_daily_cash_with_shortage_status(): void
    {
        $kasir = User::factory()->create([
            'role' => 'kasir',
            'name' => 'Kasir Dua',
            'is_active' => true,
        ]);

        $today = now()->toDateString();

        Order::create([
            'order_number' => 'TY-TEST-0002',
            'customer_name' => 'Pak Joko',
            'customer_phone' => '08123456780',
            'product_type' => 'isi_ulang',
            'quantity' => 2,
            'unit_price' => 10000,
            'shipping_cost' => 0,
            'total' => 20000,
            'delivery_method' => 'ambil_sendiri',
            'payment_method' => 'tunai',
            'payment_status' => 'lunas',
            'status' => 'selesai',
            'created_at' => now(),
        ]);

        // Uang fisik Rp 18.000 (Kurang Rp 2.000)
        $response = $this->actingAs($kasir)->post(route('admin.daily-cash.close'), [
            'closure_date' => $today,
            'counted_amount' => 18000,
            'notes' => 'Kurang 2.000 karena salah kembalian',
        ]);

        $response->assertRedirect(route('admin.daily-cash.index', ['date' => $today]));

        $closure = DailyCashClosure::where('closed_by', 'Kasir Dua')->first();
        $this->assertNotNull($closure);
        $this->assertEquals(20000, $closure->expected_amount);
        $this->assertEquals(18000, $closure->counted_amount);
        $this->assertEquals(-2000, $closure->difference_amount);
        $this->assertEquals('kurang', $closure->status);
        $this->assertTrue($closure->is_locked);
    }

    public function test_admin_can_unlock_closed_daily_cash(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
            'name' => 'Owner TOYA',
            'is_active' => true,
        ]);

        $today = now()->toDateString();

        $closure = DailyCashClosure::create([
            'closure_date' => $today,
            'expected_amount' => 10000,
            'counted_amount' => 10000,
            'difference_amount' => 0,
            'status' => 'pas',
            'closed_by' => 'Kasir',
            'closed_at' => now(),
            'is_locked' => true,
        ]);

        $response = $this->actingAs($owner)->post(route('admin.daily-cash.unlock', $closure));

        $response->assertRedirect(route('admin.daily-cash.index', ['date' => $today]));
        $response->assertSessionHas('success');

        $closure->refresh();
        $this->assertFalse($closure->is_locked);
        $this->assertEquals('Owner TOYA', $closure->unlocked_by);
    }

    public function test_authorized_user_can_update_closure(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
            'name' => 'Owner TOYA',
            'is_active' => true,
        ]);

        $today = now()->toDateString();

        $closure = DailyCashClosure::create([
            'closure_date' => $today,
            'expected_amount' => 10000,
            'counted_amount' => 8000,
            'difference_amount' => -2000,
            'status' => 'kurang',
            'closed_by' => 'Kasir',
            'closed_at' => now(),
            'is_locked' => true,
        ]);

        $response = $this->actingAs($owner)->put(route('admin.daily-cash.update', $closure), [
            'counted_amount' => 10000,
            'notes' => 'Koreksi: uang pas',
        ]);

        $response->assertRedirect(route('admin.daily-cash.index', ['date' => $today]));
        $response->assertSessionHas('success');

        $closure->refresh();
        $this->assertEquals(10000, $closure->counted_amount);
        $this->assertEquals('Koreksi: uang pas', $closure->notes);
    }

    public function test_authorized_user_can_delete_closure(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
            'name' => 'Owner TOYA',
            'is_active' => true,
        ]);

        $today = now()->toDateString();

        $closure = DailyCashClosure::create([
            'closure_date' => $today,
            'expected_amount' => 10000,
            'counted_amount' => 10000,
            'difference_amount' => 0,
            'status' => 'pas',
            'closed_by' => 'Kasir',
            'closed_at' => now(),
            'is_locked' => true,
        ]);

        $response = $this->actingAs($owner)->delete(route('admin.daily-cash.destroy', $closure));

        $response->assertRedirect(route('admin.daily-cash.index', ['date' => $today]));
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('daily_cash_closures', [
            'id' => $closure->id,
        ]);
    }
}
