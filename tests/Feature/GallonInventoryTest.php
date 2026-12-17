<?php

namespace Tests\Feature;

use App\Models\Agent;
use App\Models\GallonLoan;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GallonInventoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_gallon_inventory_page_displays_physical_gallon_assets_and_options(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        Setting::setValue('stock_water_ready', 50, 'stock');
        Setting::setValue('stock_empty_gallons', 30, 'stock');
        Setting::setValue('stock_damaged_gallons', 2, 'stock');

        // Pinjaman pelanggan aktif: 5 galon
        GallonLoan::create([
            'customer_name' => 'Pelanggan Uji',
            'customer_phone' => '081234567890',
            'quantity_loaned' => 5,
            'quantity_returned' => 0,
            'status' => 'dipinjam',
            'loan_date' => now()->toDateString(),
        ]);

        // Galon dititipkan di agen: 10 galon
        Agent::create([
            'name' => 'Agen Mitra Sejahtera',
            'phone' => '081234567891',
            'service_area' => 'Wilayah A',
            'special_price' => 6000,
            'is_active' => true,
            'loaned_gallons' => 10,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.products-stock.index'));

        $response->assertStatus(200);
        $response->assertSee('Inventaris Galon &amp; Produk', false);
        $response->assertSee('Inventaris Galon Fisik');
        // Total aset: 50 (terisi) + 30 (kosong) + 5 (pelanggan) + 10 (agen) + 2 (rusak) = 97
        $response->assertSee('Total Aset: 97 galon');
        $response->assertSee('Galon Kosong di Depot (Siap Diisi)');
        $response->assertSee('Galon Terisi di Depot (Siap Antar)');
        $response->assertSee('Sedang Dipinjam / Dititipkan di Luar');
        $response->assertSee('Galon Rusak / Afkir');
        $response->assertSee('Catat Inventaris Galon');
        $response->assertSee('Perbarui Fisik Galon');
        $response->assertSee('Riwayat Mutasi Galon');
    }

    public function test_admin_can_update_direct_physical_gallons(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        Setting::setValue('stock_water_ready', 50, 'stock');
        Setting::setValue('stock_empty_gallons', 30, 'stock');
        Setting::setValue('stock_damaged_gallons', 0, 'stock');

        $response = $this->actingAs($admin)->post(route('admin.products-stock.direct-update'), [
            'stock_water_ready' => 60,
            'stock_empty_gallons' => 40,
            'stock_damaged_gallons' => 3,
        ]);

        $response->assertRedirect();
        $this->assertEquals(60, Setting::getValue('stock_water_ready'));
        $this->assertEquals(40, Setting::getValue('stock_empty_gallons'));
        $this->assertEquals(3, Setting::getValue('stock_damaged_gallons'));
    }

    public function test_admin_can_record_various_gallon_mutations(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        Setting::setValue('stock_water_ready', 20, 'stock');
        Setting::setValue('stock_empty_gallons', 10, 'stock');
        Setting::setValue('stock_damaged_gallons', 0, 'stock');

        // 1. Beli galon baru (+5 aset galon kosong)
        $this->actingAs($admin)->post(route('admin.products-stock.mutate'), [
            'event_type' => 'beli_galon_baru',
            'quantity' => 5,
        ]);
        $this->assertEquals(15, Setting::getValue('stock_empty_gallons'));

        // 2. Pengisian galon di depot (10 galon kosong diisi jadi terisi siap antar)
        $this->actingAs($admin)->post(route('admin.products-stock.mutate'), [
            'event_type' => 'galon_diisi',
            'quantity' => 10,
        ]);
        $this->assertEquals(30, Setting::getValue('stock_water_ready'));
        $this->assertEquals(5, Setting::getValue('stock_empty_gallons'));

        // 3. Galon kosong kembali dari pelanggan (+3 kosong)
        $this->actingAs($admin)->post(route('admin.products-stock.mutate'), [
            'event_type' => 'kembali_pelanggan',
            'quantity' => 3,
        ]);
        $this->assertEquals(8, Setting::getValue('stock_empty_gallons'));

        // 4. Galon rusak / afkir (1 galon kosong rusak)
        $this->actingAs($admin)->post(route('admin.products-stock.mutate'), [
            'event_type' => 'galon_rusak',
            'quantity' => 1,
        ]);
        $this->assertEquals(7, Setting::getValue('stock_empty_gallons'));
        $this->assertEquals(1, Setting::getValue('stock_damaged_gallons'));

        $this->assertDatabaseHas('stock_logs', [
            'description' => 'Beli galon baru (tambah aset depot)',
        ]);
        $this->assertDatabaseHas('stock_logs', [
            'description' => 'Galon rusak / afkir (1 galon)',
        ]);
    }
}
