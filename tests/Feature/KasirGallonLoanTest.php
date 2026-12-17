<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\GallonLoan;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class KasirGallonLoanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::setValue('stock_empty_gallons', 100);
    }

    protected function createKasir(): User
    {
        return User::create([
            'name' => 'Kasir Rini',
            'email' => 'rini.kasir@toya.id',
            'password' => Hash::make('password123'),
            'role' => 'kasir',
            'is_active' => true,
        ]);
    }

    public function test_kasir_can_record_transaction_with_borrowed_gallon(): void
    {
        $kasir = $this->createKasir();
        $customer = Customer::create([
            'customer_code' => 'CU-9999',
            'name' => 'Pak Bambang',
            'phone' => '081399887766',
            'service_area' => 'Depot',
            'address' => 'Jl. Anggrek No. 5',
        ]);

        $response = $this->actingAs($kasir)->postJson(route('admin.kasir.store'), [
            'customer_mode' => 'existing',
            'selected_customer_id' => $customer->id,
            'payment_method' => 'tunai',
            'paid_amount' => 16000,
            'loan_gallon' => 1,
            'loan_quantity' => 2,
            'items' => [
                [
                    'product_code' => 'TY-101',
                    'product_name' => 'Air Isi Ulang Toya+',
                    'quantity' => 2,
                    'unit_price' => 8000,
                ],
            ],
        ]);

        $response->assertOk();
        $response->assertJsonPath('success', true);

        // Pastikan catatan pinjaman galon dibuat dan stok galon kosong berkurang
        $this->assertEquals(1, GallonLoan::where('customer_phone', '081399887766')->count());
        $loan = GallonLoan::where('customer_phone', '081399887766')->first();
        $this->assertEquals(2, $loan->quantity_loaned);
        $this->assertEquals(98, (int) Setting::getValue('stock_empty_gallons')); // 100 - 2

        // Kasir mencatat pengembalian galon
        $responseReturn = $this->actingAs($kasir)->postJson(route('admin.kasir.return-loan'), [
            'customer_phone' => '081399887766',
            'return_qty' => 2,
        ]);

        $responseReturn->assertOk();
        $responseReturn->assertJsonPath('success', true);
        $loan->refresh();
        $this->assertEquals('kembali', $loan->status);
        $this->assertEquals(100, (int) Setting::getValue('stock_empty_gallons')); // 98 + 2
    }
}
