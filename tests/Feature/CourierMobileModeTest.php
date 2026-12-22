<?php

namespace Tests\Feature;

use App\Models\Courier;
use App\Models\GallonLoan;
use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CourierMobileModeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::setValue('stock_water_ready', 100);
    }

    protected function createUser(string $role = 'admin'): User
    {
        return User::create([
            'name' => 'Pak Eko Kurir',
            'email' => 'kurir.eko@toya.id',
            'password' => Hash::make('password123'),
            'role' => $role,
            'is_active' => true,
        ]);
    }

    public function test_public_kurir_shortcut_redirects_to_mobile_courier_route(): void
    {
        $response = $this->get('/kurir');
        $response->assertRedirect(route('admin.couriers.mobile'));
    }

    public function test_authenticated_user_can_view_mobile_courier_interface(): void
    {
        $user = $this->createUser('kurir');
        Courier::create([
            'name' => 'Eko',
            'phone' => '081234567890',
            'vehicle' => 'Motor Roda 3',
            'plate_number' => 'R 1234 AB',
            'is_active' => true,
        ]);

        Order::create([
            'order_number' => 'ORD-TEST-001',
            'customer_name' => 'Bu Budi',
            'customer_phone' => '081298765432',
            'address' => 'Jl. Merpati No. 12, Cilacap',
            'delivery_method' => 'diantar',
            'courier_name' => 'Eko',
            'status' => 'diproses',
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

        $response = $this->actingAs($user)->get(route('admin.couriers.mobile', ['courier' => 'Eko']));

        $response->assertOk();
        $response->assertSee('MODE KURIR HP');
        $response->assertSee('Bu Budi');
        $response->assertSee('Jl. Merpati No. 12');
        $response->assertSee('Buka Maps');
        $response->assertSee('Kabari via WA');
        $response->assertSee('Selesai Diantar &amp; Terima COD', false);
    }

    public function test_courier_can_complete_delivery_and_collect_cod(): void
    {
        $user = $this->createUser('admin');

        $order = Order::create([
            'order_number' => 'ORD-COD-001',
            'customer_name' => 'Pak Ahmad',
            'customer_phone' => '081345678901',
            'address' => 'Jl. Gatot Subroto No. 45',
            'delivery_method' => 'diantar',
            'courier_name' => 'Eko',
            'status' => 'diproses',
            'payment_status' => 'belum_dibayar',
            'payment_method' => 'cod',
            'product_type' => 'isi_ulang',
            'qty_isi_ulang' => 3,
            'qty_galon_baru' => 0,
            'quantity' => 3,
            'unit_price' => 8000,
            'shipping_cost' => 0,
            'total' => 24000,
        ]);

        $response = $this->actingAs($user)->post(route('admin.couriers.mobile.complete', $order), [
            'courier_name' => 'Eko',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $order->refresh();
        $this->assertEquals('selesai', $order->status);
        $this->assertEquals('lunas', $order->payment_status);
        $this->assertNotNull($order->completed_at);
        $this->assertEquals(97, (int) Setting::getValue('stock_water_ready')); // 100 - 3 gallons
    }

    public function test_courier_sees_borrowed_gallon_warning_and_can_record_loan_on_complete(): void
    {
        $user = $this->createUser('kurir');
        Setting::setValue('stock_empty_gallons', 50);

        GallonLoan::create([
            'customer_name' => 'Pak Joko',
            'customer_phone' => '08122334455',
            'quantity_loaned' => 2,
            'quantity_returned' => 0,
            'loan_date' => now()->toDateString(),
            'status' => 'dipinjam',
        ]);

        $order = Order::create([
            'order_number' => 'ORD-LOAN-001',
            'customer_name' => 'Pak Joko',
            'customer_phone' => '08122334455',
            'address' => 'Jl. Kenanga No. 10',
            'delivery_method' => 'diantar',
            'courier_name' => 'Eko',
            'status' => 'diproses',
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

        // Cek peringatan muncul di layar HP kurir
        $responseView = $this->actingAs($user)->get(route('admin.couriers.mobile', ['courier' => 'Eko']));
        $responseView->assertOk();
        $responseView->assertSee('Pelanggan meminjam 2 galon kosong!');

        // Kurir selesaikan pengantaran dan catat 1 galon pinjam lagi karena pelanggan belum tukar
        $responseComplete = $this->actingAs($user)->post(route('admin.couriers.mobile.complete', $order), [
            'courier_name' => 'Eko',
            'loan_gallon' => 1,
            'loan_quantity' => 1,
        ]);

        $responseComplete->assertRedirect();
        $this->assertEquals(49, (int) Setting::getValue('stock_empty_gallons')); // 50 - 1
        $this->assertEquals(2, GallonLoan::where('customer_phone', '08122334455')->count());

        // Kurir mencatat pengembalian 2 galon kosong dari pelanggan di lapangan
        $responseReturn = $this->actingAs($user)->post(route('admin.couriers.mobile.return-loan'), [
            'customer_phone' => '08122334455',
            'return_qty' => 2,
        ]);

        $responseReturn->assertRedirect();
        $responseReturn->assertSessionHas('success');
        $this->assertEquals(51, (int) Setting::getValue('stock_empty_gallons')); // 49 + 2
    }

    public function test_accepting_incoming_order_with_selected_courier_routes_only_to_that_courier(): void
    {
        $admin = $this->createUser('admin');
        Courier::create(['name' => 'Eko', 'phone' => '081111111111', 'is_active' => true]);
        Courier::create(['name' => 'Asep', 'phone' => '082222222222', 'is_active' => true]);

        $orderEko = Order::create([
            'order_number' => 'TY-20261217-EKO01',
            'customer_name' => 'Pelanggan Untuk Eko',
            'customer_phone' => '628111000111',
            'address' => 'Jl. Mawar No. 1',
            'delivery_method' => 'diantar',
            'status' => 'menunggu_konfirmasi',
            'payment_method' => 'cod',
            'payment_status' => 'belum_dibayar',
            'product_type' => 'isi_ulang',
            'qty_isi_ulang' => 1,
            'qty_galon_baru' => 0,
            'quantity' => 1,
            'unit_price' => 8000,
            'shipping_cost' => 0,
            'total' => 8000,
        ]);

        $orderAsep = Order::create([
            'order_number' => 'TY-20261217-ASEP1',
            'customer_name' => 'Pelanggan Untuk Asep',
            'customer_phone' => '628222000222',
            'address' => 'Jl. Melati No. 2',
            'delivery_method' => 'diantar',
            'status' => 'menunggu_konfirmasi',
            'payment_method' => 'cod',
            'payment_status' => 'belum_dibayar',
            'product_type' => 'isi_ulang',
            'qty_isi_ulang' => 2,
            'qty_galon_baru' => 0,
            'quantity' => 2,
            'unit_price' => 8000,
            'shipping_cost' => 0,
            'total' => 16000,
        ]);

        $this->actingAs($admin)->post(route('admin.orders.accept', $orderEko), [
            'courier_name' => 'Eko',
        ])->assertRedirect();

        $this->actingAs($admin)->post(route('admin.orders.accept', $orderAsep), [
            'courier_name' => 'Asep',
        ])->assertRedirect();

        $this->assertEquals('Eko', $orderEko->fresh()->courier_name);
        $this->assertEquals('Asep', $orderAsep->fresh()->courier_name);

        session()->forget(['success', 'error', 'warning']);

        // Mode HP Eko hanya melihat pesanan Eko dan tidak menampilkan pengantar lain
        $ekoView = $this->actingAs($admin)->get(route('admin.couriers.mobile', ['courier' => 'Eko']));
        $ekoView->assertOk();
        $ekoView->assertSee('<h1 class="cm-heading">Eko</h1>', false);
        $ekoView->assertSee('Kembali ke Semua Kurir');
        $ekoView->assertDontSee('Pilih Pengantar:');
        $ekoView->assertDontSee('courier=Asep');
        $ekoView->assertSee('Pelanggan Untuk Eko');
        $ekoView->assertDontSee('Pelanggan Untuk Asep');

        // Mode HP Asep hanya melihat pesanan Asep dan tidak menampilkan pengantar lain
        $asepView = $this->actingAs($admin)->get(route('admin.couriers.mobile', ['courier' => 'Asep']));
        $asepView->assertOk();
        $asepView->assertSee('<h1 class="cm-heading">Asep</h1>', false);
        $asepView->assertSee('Kembali ke Semua Kurir');
        $asepView->assertDontSee('Pilih Pengantar:');
        $asepView->assertDontSee('courier=Eko');
        $asepView->assertSee('Pelanggan Untuk Asep');
        $asepView->assertDontSee('Pelanggan Untuk Eko');
        $asepView->assertSee('Kembali ke Tampilan Admin');

        // Semua Kurir menampilkan heading Pengantar dan filter Pilih Pengantar
        $allView = $this->actingAs($admin)->get(route('admin.couriers.mobile', ['courier' => 'all']));
        $allView->assertOk();
        $allView->assertSee('<h1 class="cm-heading">Pengantar</h1>', false);
        $allView->assertSee('Pilih Pengantar:');
        $allView->assertDontSee('Kembali ke Semua Kurir');

        $staff = User::create([
            'name' => 'Kurir Staff',
            'email' => 'kurir.staff@toya.id',
            'password' => Hash::make('password123'),
            'role' => 'staff',
            'is_active' => true,
        ]);

        $staffView = $this->actingAs($staff)->get(route('admin.couriers.mobile'));
        $staffView->assertOk();
        $staffView->assertDontSee('Kembali ke Tampilan Admin');
    }

    public function test_mobile_mode_filters_delivered_gallons_by_month_and_year(): void
    {
        $admin = $this->createUser('admin');
        Courier::create(['name' => 'Eko', 'phone' => '081111111111', 'is_active' => true]);
        Courier::create(['name' => 'Abcd', 'phone' => '082222222222', 'is_active' => true]);

        $novEko = Order::create([
            'order_number' => 'TY-20261110-EKO01',
            'customer_name' => 'Pelanggan Nov Eko',
            'customer_phone' => '628111111001',
            'address' => 'Jl. Nov 1',
            'delivery_method' => 'diantar',
            'courier_name' => 'Eko',
            'status' => 'selesai',
            'payment_method' => 'tunai',
            'payment_status' => 'lunas',
            'product_type' => 'isi_ulang',
            'qty_isi_ulang' => 4,
            'qty_galon_baru' => 0,
            'quantity' => 4,
            'unit_price' => 8000,
            'shipping_cost' => 0,
            'total' => 32000,
        ]);
        Order::where('id', $novEko->id)->update(['created_at' => '2026-11-10 10:00:00']);

        $novAbcd = Order::create([
            'order_number' => 'TY-20261112-ABCD1',
            'customer_name' => 'Pelanggan Nov Abcd',
            'customer_phone' => '628222222001',
            'address' => 'Jl. Nov 2',
            'delivery_method' => 'diantar',
            'courier_name' => 'Abcd',
            'status' => 'selesai',
            'payment_method' => 'tunai',
            'payment_status' => 'lunas',
            'product_type' => 'isi_ulang',
            'qty_isi_ulang' => 5,
            'qty_galon_baru' => 0,
            'quantity' => 5,
            'unit_price' => 8000,
            'shipping_cost' => 0,
            'total' => 40000,
        ]);
        Order::where('id', $novAbcd->id)->update(['created_at' => '2026-11-12 10:00:00']);

        $decEko = Order::create([
            'order_number' => 'TY-20261205-EKO02',
            'customer_name' => 'Pelanggan Des Eko',
            'customer_phone' => '628111111002',
            'address' => 'Jl. Des 1',
            'delivery_method' => 'diantar',
            'courier_name' => 'Eko',
            'status' => 'selesai',
            'payment_method' => 'tunai',
            'payment_status' => 'lunas',
            'product_type' => 'isi_ulang',
            'qty_isi_ulang' => 3,
            'qty_galon_baru' => 0,
            'quantity' => 3,
            'unit_price' => 8000,
            'shipping_cost' => 0,
            'total' => 24000,
        ]);
        Order::where('id', $decEko->id)->update(['created_at' => '2026-12-05 10:00:00']);

        // November 2026 untuk Semua Kurir: 4 + 5 = 9 galon (2 pesanan)
        $novAll = $this->actingAs($admin)->get(route('admin.couriers.mobile', [
            'courier' => 'all',
            'month' => 11,
            'year' => 2026,
            'tab' => 'selesai',
        ]));
        $novAll->assertOk();
        $novAll->assertSee('Antar November 2026:');
        $novAll->assertSee('9 galon');
        $novAll->assertSee('(2 pesanan)');
        $novAll->assertSee('Pelanggan Nov Eko');
        $novAll->assertSee('Pelanggan Nov Abcd');
        $novAll->assertDontSee('Pelanggan Des Eko');

        // November 2026 khusus Eko: 4 galon (1 pesanan)
        $novEkoView = $this->actingAs($admin)->get(route('admin.couriers.mobile', [
            'courier' => 'Eko',
            'month' => 11,
            'year' => 2026,
            'tab' => 'selesai',
        ]));
        $novEkoView->assertOk();
        $novEkoView->assertSee('Antar November 2026:');
        $novEkoView->assertSee('4 galon');
        $novEkoView->assertSee('(1 pesanan)');
        $novEkoView->assertSee('Pelanggan Nov Eko');
        $novEkoView->assertDontSee('Pelanggan Nov Abcd');
    }

    public function test_courier_admin_uses_calendar_weeks_for_december_2026_and_supports_date_search(): void
    {
        $admin = $this->createUser('admin');

        Courier::create([
            'name' => 'Eko',
            'role_title' => 'Pengantar',
            'is_active' => true,
        ]);

        Courier::create([
            'name' => 'Abcd',
            'role_title' => 'Pengantar',
            'is_active' => true,
        ]);

        // Desember 2026: M1 = Tgl 1-5, M2 = Tgl 6-12, ..., M5 = Tgl 27-31
        $oM1 = Order::create([
            'order_number' => 'TY-20261205-EKO',
            'customer_name' => 'Pelanggan M1',
            'customer_phone' => '628111111101',
            'address' => 'Jl. M1 No. 5',
            'delivery_method' => 'diantar',
            'courier_name' => 'Eko',
            'status' => 'selesai',
            'payment_method' => 'tunai',
            'payment_status' => 'lunas',
            'product_type' => 'isi_ulang',
            'qty_isi_ulang' => 3,
            'qty_galon_baru' => 0,
            'quantity' => 3,
            'unit_price' => 8000,
            'shipping_cost' => 0,
            'total' => 24000,
        ]);
        Order::where('id', $oM1->id)->update(['created_at' => '2026-12-05 09:00:00']);

        $oM2 = Order::create([
            'order_number' => 'TY-20261206-EKO',
            'customer_name' => 'Pelanggan M2',
            'customer_phone' => '628111111102',
            'address' => 'Jl. M2 No. 6',
            'delivery_method' => 'diantar',
            'courier_name' => 'Eko',
            'status' => 'selesai',
            'payment_method' => 'tunai',
            'payment_status' => 'lunas',
            'product_type' => 'isi_ulang',
            'qty_isi_ulang' => 5,
            'qty_galon_baru' => 0,
            'quantity' => 5,
            'unit_price' => 8000,
            'shipping_cost' => 0,
            'total' => 40000,
        ]);
        Order::where('id', $oM2->id)->update(['created_at' => '2026-12-06 09:00:00']);

        $oM5 = Order::create([
            'order_number' => 'TY-20261231-ABCD',
            'customer_name' => 'Pelanggan M5',
            'customer_phone' => '628222222205',
            'address' => 'Jl. M5 No. 31',
            'delivery_method' => 'diantar',
            'courier_name' => 'Abcd',
            'status' => 'selesai',
            'payment_method' => 'tunai',
            'payment_status' => 'lunas',
            'product_type' => 'isi_ulang',
            'qty_isi_ulang' => 7,
            'qty_galon_baru' => 0,
            'quantity' => 7,
            'unit_price' => 8000,
            'shipping_cost' => 0,
            'total' => 56000,
        ]);
        Order::where('id', $oM5->id)->update(['created_at' => '2026-12-31 09:00:00']);

        $timResponse = $this->actingAs($admin)->get(route('admin.couriers.index', [
            'tab' => 'tim',
            'month' => 12,
            'year' => 2026,
        ]));
        $timResponse->assertOk();
        $timResponse->assertSee('Minggu 1 (Tgl 1–5)');
        $timResponse->assertSee('Minggu 2 (Tgl 6–12)');
        $timResponse->assertSee('Minggu 5 (Tgl 27–31)');
        $timResponse->assertSee('M1 (1–5):');
        $timResponse->assertSee('M2 (6–12):');
        $timResponse->assertSee('M5 (27–31):');
        $timResponse->assertSee('M1 (1–5): 3');
        $timResponse->assertSee('M2 (6–12): 5');
        $timResponse->assertSee('M5 (27–31): 7');

        // Filter Minggu 2 (Tgl 6-12 Des 2026) -> hanya order tgl 6 (5 galon), tidak termasuk tgl 5
        $week2Response = $this->actingAs($admin)->get(route('admin.couriers.index', [
            'tab' => 'rekap',
            'month' => 12,
            'year' => 2026,
            'week' => 2,
        ]));
        $week2Response->assertOk();
        $week2Response->assertSee('5 galon');

        // Pencarian rentang tanggal 2026-12-06 s.d. 2026-12-31 -> 5 + 7 = 12 galon (tidak termasuk tgl 5)
        $dateSearchAdmin = $this->actingAs($admin)->get(route('admin.couriers.index', [
            'tab' => 'tim',
            'date_from' => '2026-12-06',
            'date_to' => '2026-12-31',
        ]));
        $dateSearchAdmin->assertOk();
        $dateSearchAdmin->assertSee('6 Des 2026 – 31 Des 2026');
        $dateSearchAdmin->assertSee('12 galon');

        // Pencarian rentang tanggal di Mode Kurir HP
        $dateSearchMobile = $this->actingAs($admin)->get(route('admin.couriers.mobile', [
            'courier' => 'Eko',
            'tab' => 'selesai',
            'date_from' => '2026-12-01',
            'date_to' => '2026-12-05',
        ]));
        $dateSearchMobile->assertOk();
        $dateSearchMobile->assertSee('1 Des 2026 – 5 Des 2026');
        $dateSearchMobile->assertSee('3 galon');
        $dateSearchMobile->assertSee('Pelanggan M1');
        $dateSearchMobile->assertDontSee('Pelanggan M2');
    }
}
