<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CustomerDuplicateCheckTest extends TestCase
{
    use RefreshDatabase;

    protected function createAdminUser(): User
    {
        return User::create([
            'name' => 'Admin Test',
            'email' => 'admin.dup@toya.id',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    public function test_duplicate_check_detects_phone_match(): void
    {
        $admin = $this->createAdminUser();

        $existing = Customer::create([
            'customer_code' => 'CU-10001',
            'name' => 'Bapak Slamet',
            'phone' => '081234567890',
            'service_area' => 'Depot Pusat',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->getJson(route('admin.customers.check-duplicate', [
            'phone' => '081234567890',
            'name' => 'Orang Lain',
        ]));

        $response->assertOk()
            ->assertJson([
                'exists' => true,
                'matched_by' => 'phone',
                'customer' => [
                    'id' => $existing->id,
                    'customer_code' => 'CU-10001',
                    'name' => 'Bapak Slamet',
                ],
            ]);
    }

    public function test_duplicate_check_detects_name_match(): void
    {
        $admin = $this->createAdminUser();

        $existing = Customer::create([
            'customer_code' => 'CU-10002',
            'name' => 'Ibu Siti Khodijah',
            'phone' => '089876543210',
            'service_area' => 'Area Mrican',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->getJson(route('admin.customers.check-duplicate', [
            'name' => 'ibu siti khodijah',
            'phone' => '',
        ]));

        $response->assertOk()
            ->assertJson([
                'exists' => true,
                'matched_by' => 'name',
                'customer' => [
                    'id' => $existing->id,
                    'customer_code' => 'CU-10002',
                    'name' => 'Ibu Siti Khodijah',
                ],
            ]);
    }

    public function test_duplicate_check_returns_false_for_no_match(): void
    {
        $admin = $this->createAdminUser();

        $response = $this->actingAs($admin)->getJson(route('admin.customers.check-duplicate', [
            'name' => 'Pelanggan Baru Unik',
            'phone' => '087711223344',
        ]));

        $response->assertOk()
            ->assertJson([
                'exists' => false,
            ]);
    }

    public function test_duplicate_check_ignores_phone_shorter_than_9_digits(): void
    {
        $admin = $this->createAdminUser();

        Customer::create([
            'customer_code' => 'CU-10003',
            'name' => 'Customer Pendek',
            'phone' => '12345678',
            'service_area' => 'Depot Pusat',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->getJson(route('admin.customers.check-duplicate', [
            'phone' => '12345678',
        ]));

        $response->assertOk()
            ->assertJson([
                'exists' => false,
            ]);
    }

    public function test_customer_store_with_force_new_creates_new_record_even_with_same_phone(): void
    {
        $admin = $this->createAdminUser();

        Customer::create([
            'customer_code' => 'CU-10004',
            'name' => 'Ibu Ratna',
            'phone' => Order::normalizePhone('081234567899'),
            'service_area' => 'Depot Pusat',
            'is_active' => true,
        ]);

        $initialCount = Customer::count();

        // Tanpa force_new -> update customer yang ada
        $response = $this->actingAs($admin)->post(route('admin.customers.store'), [
            'name' => 'Ibu Ratna Update',
            'phone' => '081234567899',
            'service_area' => 'Depot Pusat',
        ]);
        $response->assertRedirect();
        $this->assertEquals($initialCount, Customer::count());

        // Dengan force_new = 1 -> membuat record pelanggan baru tersendiri
        $responseSuccess = $this->actingAs($admin)->post(route('admin.customers.store'), [
            'name' => 'Ibu Ratna Kembar',
            'phone' => '081234567899',
            'service_area' => 'Depot Pusat',
            'force_new' => 1,
        ]);
        $responseSuccess->assertRedirect();
        $this->assertEquals($initialCount + 1, Customer::count());
        $this->assertDatabaseHas('customers', [
            'name' => 'Ibu Ratna Kembar',
            'phone' => Order::normalizePhone('081234567899'),
        ]);
    }

    public function test_adding_agent_with_existing_name_marks_customer_as_agent_without_duplicate(): void
    {
        $admin = $this->createAdminUser();

        $existing = Customer::create([
            'customer_code' => 'CU-10005',
            'name' => 'Toko Barokah Jaya',
            'phone' => '081399887766',
            'service_area' => 'Depot Pusat',
            'special_notes' => null,
            'is_active' => true,
        ]);

        $initialCustomerCount = Customer::count();

        // Admin adds new agent with matching name
        $response = $this->actingAs($admin)->post(route('admin.agents.store'), [
            'name' => 'Toko Barokah Jaya',
            'phone' => '081399887766',
            'service_area' => 'Depot Pusat',
            'address' => 'Jl. Merdeka No. 45',
            'special_price' => 6000,
        ]);

        $response->assertRedirect(route('admin.agents.index'));
        $response->assertSessionHas('success');

        // Customer count must remain unchanged (no duplicate record)
        $this->assertEquals($initialCustomerCount, Customer::count());

        // The existing customer is now marked as an agent
        $existing->refresh();
        $this->assertStringContainsString('Agen', (string) $existing->special_notes);
        $this->assertStringContainsString('6.000', (string) $existing->special_notes);
    }

    public function test_spreadsheet_import_does_not_overwrite_existing_customer_with_different_name(): void
    {
        $admin = $this->createAdminUser();

        // 1. Pelanggan lama yang sudah ada di sistem (Annisa dengan pesanan)
        $annisa = Customer::create([
            'customer_code' => 'CU-10066',
            'name' => 'Annisa',
            'phone' => '6285176906860',
            'gender' => 'perempuan',
            'total_orders' => 1,
            'total_spent' => 5000,
        ]);

        $annisaOrder = Order::create([
            'order_number' => 'TY-20261118-TEST01',
            'customer_id' => $annisa->id,
            'customer_name' => 'Annisa',
            'customer_phone' => '6285176906860',
            'address' => 'Jl. Mawar No. 12',
            'product_type' => 'isi_ulang',
            'qty_isi_ulang' => 1,
            'qty_galon_baru' => 0,
            'quantity' => 1,
            'unit_price' => 5000,
            'total' => 5000,
            'delivery_method' => 'diantar',
            'payment_method' => 'tunai',
            'payment_status' => 'lunas',
            'status' => 'diproses',
            'is_manual' => true,
        ]);

        // 2. Impor spreadsheet yang membawa baris CU-10066 tetapi atas nama 'Kedai Gajog'
        $csv = implode("\n", [
            'Customer ID,Nama Customer,Jenis Kelamin,No. HP,Alamat',
            'CU-10066,Kedai Gajog,Laki-laki,,Jl. Kendeng Kuripan Kesugihan',
        ]);

        $file = UploadedFile::fake()->createWithContent('data_pelanggan.csv', $csv);

        $res = $this->actingAs($admin)->post(route('admin.dashboard.import'), [
            'spreadsheet_file' => $file,
        ]);

        $res->assertRedirect();
        $res->assertSessionHas('success');

        // 3. Verifikasi Annisa TIDAK tertimpa
        $annisa->refresh();
        $this->assertSame('Annisa', $annisa->name);
        $this->assertSame('6285176906860', $annisa->phone);
        $this->assertSame('perempuan', $annisa->gender);

        // Pesanan Annisa tetap atas nama Annisa
        $annisaOrder->refresh();
        $this->assertSame('Annisa', $annisaOrder->customer_name);
        $this->assertSame($annisa->id, $annisaOrder->customer_id);

        // 4. Verifikasi Kedai Gajog dibuat sebagai pelanggan tersendiri dan tidak bentrok
        $kedaiGajog = Customer::where('name', 'Kedai Gajog')->first();
        $this->assertNotNull($kedaiGajog);
        $this->assertNotEquals($annisa->id, $kedaiGajog->id);
        $this->assertNotEquals('CU-10066', $kedaiGajog->customer_code);
        $this->assertStringStartsWith('CU-', (string) $kedaiGajog->customer_code);
        $this->assertStringContainsString('Jl. Kendeng', (string) $kedaiGajog->address);
    }
}
