<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Agent;
use App\Models\Courier;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Income;
use App\Models\InventoryItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\StaffAttendance;
use App\Models\StockLog;
use App\Models\User;
use App\Support\AdminBootstrap;
use App\Support\SpreadsheetReportImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function createAdmin(string $role = 'owner'): User
    {
        AdminBootstrap::ensureCatalogAndSettings();

        return User::create([
            'name' => 'Admin TOYA',
            'email' => $role.'@toya.id',
            'password' => Hash::make('SecretPass123!'),
            'role' => $role,
            'is_active' => true,
        ]);
    }

    public function test_unauthenticated_visitor_cannot_open_dashboard(): void
    {
        $this->get('/admin/dashboard')->assertRedirect(route('admin.login'));
        $this->get('/admin/impor-ekspor')->assertRedirect(route('admin.login'));
        $this->get('/admin/pesanan')->assertRedirect(route('admin.login'));
        $this->get('/admin/produk')->assertRedirect(route('admin.login'));
        $this->get('/admin/pelanggan')->assertRedirect(route('admin.login'));
        $this->get('/admin/laporan')->assertRedirect(route('admin.login'));
        $this->get('/admin/pengaturan')->assertRedirect(route('admin.login'));
    }

    public function test_login_and_logout_work_properly(): void
    {
        $admin = $this->createAdmin('owner');

        $this->post('/admin/login', [
            'email' => $admin->email,
            'password' => 'SecretPass123!',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);

        $this->post('/admin/logout')->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_four_roles_admin_manager_staff_kasir_can_login_and_have_expected_access(): void
    {
        AdminBootstrap::ensureCatalogAndSettings();

        // 1. Admin / Owner (Akses Penuh)
        $adminRes = $this->post('/admin/login', [
            'email' => 'admin@toyaplus.id',
            'password' => 'admin123',
        ]);
        $adminRes->assertRedirect(route('admin.dashboard'));
        $adminUser = User::where('email', 'admin@toyaplus.id')->first();
        $this->assertNotNull($adminUser);
        $this->assertTrue($adminUser->isAdmin());
        $this->assertTrue($adminUser->canModifyData());
        $this->assertSame('Admin Utama', $adminUser->roleLabel());

        $this->post('/admin/logout');

        // 2. Manager (Monitoring / Read-Only)
        $managerRes = $this->post('/admin/login', [
            'email' => 'manager@toyaplus.id',
            'password' => 'manager123',
        ]);
        $managerRes->assertRedirect(route('admin.dashboard'));
        $managerUser = User::where('email', 'manager@toyaplus.id')->first();
        $this->assertNotNull($managerUser);
        $this->assertTrue($managerUser->isManager());
        $this->assertFalse($managerUser->canModifyData());
        $this->assertSame('Manager (Read-Only)', $managerUser->roleLabel());

        $this->post('/admin/logout');

        // 3. Staff (Operasional Depot & Gudang)
        $staffRes = $this->post('/admin/login', [
            'email' => 'staff@toyaplus.id',
            'password' => 'staff123',
        ]);
        $staffRes->assertRedirect(route('admin.dashboard'));
        $staffUser = User::where('email', 'staff@toyaplus.id')->first();
        $this->assertNotNull($staffUser);
        $this->assertTrue($staffUser->isStaff());
        $this->assertTrue($staffUser->canModifyData());
        $this->assertSame('Staff Operasional', $staffUser->roleLabel());

        $this->post('/admin/logout');

        // 4. Kasir (POS Kasir & Transaksi)
        $kasirRes = $this->post('/admin/login', [
            'email' => 'kasir@toyaplus.id',
            'password' => 'kasir123',
        ]);
        $kasirRes->assertRedirect(route('admin.dashboard'));
        $kasirUser = User::where('email', 'kasir@toyaplus.id')->first();
        $this->assertNotNull($kasirUser);
        $this->assertTrue($kasirUser->isKasir());
        $this->assertTrue($kasirUser->canModifyData());
        $this->assertSame('Kasir Depot', $kasirUser->roleLabel());

        $this->post('/admin/logout');
    }

    public function test_new_customer_order_appears_on_dashboard_and_order_detail_is_accurate(): void
    {
        $admin = $this->createAdmin('owner');

        $this->post('/pesan', [
            'customer_name' => 'Budi Santoso',
            'customer_phone' => '081234567890',
            'qty_isi_ulang' => 2,
            'qty_galon_baru' => 1,
            'delivery_method' => 'diantar',
            'service_area' => 'Desa Sukamaju',
            'address' => 'Jl. Merdeka No. 10 RT 01 RW 02',
            'payment_method' => 'cod',
        ]);

        $order = Order::firstOrFail();

        $dashboard = $this->actingAs($admin)->get('/admin/dashboard');
        $dashboard->assertStatus(200);
        $dashboard->assertSee($order->order_number);
        $dashboard->assertSee('Budi Santoso');

        $detail = $this->actingAs($admin)->get('/admin/pesanan/'.$order->id);
        $detail->assertStatus(200);
        $detail->assertSee($order->order_number);
        $detail->assertSee('6281234567890');
        $detail->assertSee(urlencode("Halo, Kak. Kami dari TOYA ingin mengonfirmasi pesanan nomor {$order->order_number}."));
    }

    public function test_status_transitions_are_validated_and_final_status_cannot_be_reverted(): void
    {
        $admin = $this->createAdmin('owner');

        // Pesanan Ambil Sendiri tidak boleh masuk ke status Dalam Pengiriman (dikirim)
        $pickupOrder = Order::create([
            'order_number' => 'TY-20261026-PICKUP',
            'customer_name' => 'Siti Aminah',
            'customer_phone' => '6281234567890',
            'address' => 'Ambil sendiri di depot',
            'product_type' => 'isi_ulang',
            'qty_isi_ulang' => 2,
            'qty_galon_baru' => 0,
            'quantity' => 2,
            'unit_price' => 8000,
            'shipping_cost' => 0,
            'total' => 16000,
            'delivery_method' => 'ambil_sendiri',
            'delivery_date' => now()->toDateString(),
            'payment_method' => 'cod',
            'status' => 'dikonfirmasi',
            'payment_status' => 'belum_dibayar',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.orders.quick-status', $pickupOrder), ['status' => 'dikirim'])
            ->assertSessionHas('error');

        $this->assertEquals('dikonfirmasi', $pickupOrder->fresh()->status);

        // Selesaikan pesanan
        $this->actingAs($admin)
            ->post(route('admin.orders.quick-status', $pickupOrder), ['status' => 'selesai'])
            ->assertSessionHas('success');

        $this->assertEquals('selesai', $pickupOrder->fresh()->status);

        // Pesanan yang sudah selesai tidak boleh diubah kembali menjadi diproses atau dibatalkan
        $this->actingAs($admin)
            ->post(route('admin.orders.quick-status', $pickupOrder), ['status' => 'diproses'])
            ->assertSessionHas('error');

        $this->assertEquals('selesai', $pickupOrder->fresh()->status);
    }

    public function test_product_price_change_preserves_old_order_historical_prices(): void
    {
        $admin = $this->createAdmin('owner');

        $order = Order::create([
            'order_number' => 'TY-20261026-HIST01',
            'customer_name' => 'Pak Hendra',
            'customer_phone' => '6281234567899',
            'address' => 'Ambil sendiri di depot',
            'product_type' => 'isi_ulang',
            'qty_isi_ulang' => 2,
            'qty_galon_baru' => 0,
            'quantity' => 2,
            'unit_price' => 8000,
            'shipping_cost' => 0,
            'total' => 16000,
            'delivery_method' => 'ambil_sendiri',
            'payment_method' => 'cod',
            'status' => 'dikonfirmasi',
            'payment_status' => 'lunas',
        ]);

        $product = Product::where('code', 'isi_ulang')->firstOrFail();

        $this->actingAs($admin)->put('/admin/produk/'.$product->id, [
            'name' => 'Isi Ulang Air Galon',
            'price' => 9500,
            'unit' => 'galon',
            'price_description' => 'Deskripsi diperbarui',
            'sort_order' => 1,
            'is_active' => 1,
        ])->assertRedirect();

        $this->assertEquals(9500, $product->fresh()->price);
        $this->assertEquals(16000, $order->fresh()->total);
        $this->assertEquals(8000, $order->fresh()->historicalPriceIsiUlang());
    }

    public function test_reports_exclude_cancelled_orders_from_sales_total(): void
    {
        $admin = $this->createAdmin('owner');

        Order::create([
            'order_number' => 'TY-20261026-VALID1',
            'customer_name' => 'Pelanggan Aktif',
            'customer_phone' => '628111111111',
            'address' => 'Ambil sendiri di depot',
            'product_type' => 'isi_ulang',
            'qty_isi_ulang' => 3,
            'qty_galon_baru' => 0,
            'quantity' => 3,
            'unit_price' => 8000,
            'shipping_cost' => 0,
            'total' => 24000,
            'delivery_method' => 'ambil_sendiri',
            'payment_method' => 'cod',
            'status' => 'selesai',
            'payment_status' => 'lunas',
        ]);

        Order::create([
            'order_number' => 'TY-20261026-CANCEL',
            'customer_name' => 'Pelanggan Batal',
            'customer_phone' => '628222222222',
            'address' => 'Ambil sendiri di depot',
            'product_type' => 'isi_ulang',
            'qty_isi_ulang' => 5,
            'qty_galon_baru' => 0,
            'quantity' => 5,
            'unit_price' => 8000,
            'shipping_cost' => 0,
            'total' => 40000,
            'delivery_method' => 'ambil_sendiri',
            'payment_method' => 'cod',
            'status' => 'dibatalkan',
            'payment_status' => 'belum_dibayar',
        ]);

        $response = $this->actingAs($admin)->get('/admin/laporan?period=daily');
        $response->assertStatus(200);
        $response->assertSee('Rp 24.000');
    }

    public function test_admin_can_update_order_details_including_phone_and_landmark(): void
    {
        $admin = $this->createAdmin('owner');

        $order = Order::create([
            'order_number' => 'TY-20261109-EDIT1',
            'customer_name' => 'Pelanggan Asli',
            'customer_phone' => '081234567890',
            'address' => 'Jl. Mawar No. 10',
            'landmark' => 'Dekat pos satpam',
            'service_area' => 'Area 1',
            'product_type' => 'isi_ulang',
            'qty_isi_ulang' => 2,
            'qty_galon_baru' => 0,
            'quantity' => 2,
            'unit_price' => 8000,
            'shipping_cost' => 2000,
            'total' => 18000,
            'delivery_method' => 'diantar',
            'payment_method' => 'cod',
            'status' => 'menunggu_konfirmasi',
            'payment_status' => 'belum_dibayar',
        ]);

        $response = $this->actingAs($admin)->put(route('admin.orders.update', $order), [
            'customer_name' => 'Pelanggan Asli',
            'customer_phone' => '085176906860',
            'qty_isi_ulang' => 2,
            'qty_galon_baru' => 0,
            'delivery_method' => 'diantar',
            'service_area' => 'Area 1',
            'address' => 'Jl. Mawar No. 10',
            'landmark' => 'Pagar hitam depan warung',
            'maps_link' => 'https://maps.google.com/?q=-7.123,110.123',
            'shipping_cost' => 2000,
            'status' => 'menunggu_konfirmasi',
        ]);

        $response->assertSessionHas('success');
        $order->refresh();
        $this->assertEquals('6285176906860', $order->customer_phone);
        $this->assertEquals('Pagar hitam depan warung', $order->landmark);
        $this->assertEquals('https://maps.google.com/?q=-7.123,110.123', $order->maps_link);
    }

    public function test_dashboard_displays_yearly_summary_charts_and_loyal_customers(): void
    {
        $admin = $this->createAdmin('owner');
        $year = now()->year;
        $dateFirst = now()->startOfYear()->addDays(5);
        $dateSecond = now()->startOfYear()->addDays(12);

        Order::create([
            'order_number' => 'TY-DASH-001',
            'customer_name' => 'Bu Rina',
            'customer_phone' => '628111222333',
            'address' => 'Jl. Melati No. 1',
            'product_type' => 'isi_ulang',
            'qty_isi_ulang' => 3,
            'qty_galon_baru' => 0,
            'quantity' => 3,
            'unit_price' => 8000,
            'shipping_cost' => 0,
            'total' => 24000,
            'delivery_method' => 'diantar',
            'payment_method' => 'cod',
            'status' => 'selesai',
            'payment_status' => 'lunas',
            'created_at' => $dateFirst,
            'updated_at' => $dateFirst,
        ]);

        Order::create([
            'order_number' => 'TY-DASH-002',
            'customer_name' => 'Bu Rina',
            'customer_phone' => '628111222333',
            'address' => 'Jl. Melati No. 1',
            'product_type' => 'isi_ulang',
            'qty_isi_ulang' => 4,
            'qty_galon_baru' => 0,
            'quantity' => 4,
            'unit_price' => 8000,
            'shipping_cost' => 0,
            'total' => 32000,
            'delivery_method' => 'diantar',
            'payment_method' => 'tunai',
            'status' => 'selesai',
            'payment_status' => 'lunas',
            'created_at' => $dateSecond,
            'updated_at' => $dateSecond,
        ]);

        Order::create([
            'order_number' => 'TY-DASH-003',
            'customer_name' => 'Pak Dede',
            'customer_phone' => '628222333444',
            'address' => 'Jl. Kenanga No. 5',
            'product_type' => 'isi_ulang',
            'qty_isi_ulang' => 2,
            'qty_galon_baru' => 0,
            'quantity' => 2,
            'unit_price' => 8000,
            'shipping_cost' => 0,
            'total' => 16000,
            'delivery_method' => 'ambil_sendiri',
            'payment_method' => 'tunai',
            'status' => 'selesai',
            'payment_status' => 'lunas',
            'created_at' => $dateFirst,
            'updated_at' => $dateFirst,
        ]);

        Expense::create([
            'category' => 'Operasional',
            'amount' => 150000,
            'expense_date' => $dateFirst->toDateString(),
            'description' => 'Bensin kurir',
            'created_by' => $admin->name,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard', ['year' => $year]));

        $response->assertStatus(200);
        $response->assertSee('Ringkasan tahun '.$year);
        $response->assertSee('Impor spreadsheet');
        $response->assertSee('Ekspor');
        $response->assertSee('Pemasukan dan pengeluaran per bulan');
        $response->assertSee('bar-real-val');
        $response->assertSee('150.000');
        $response->assertSee('#1d6fe8', false);
        $response->assertSee('#f96b27', false);
        $response->assertSee('Galon terjual per bulan');
        $response->assertSee('gallon-bar-val');
        $response->assertDontSee('gallonAreaGradient');
        $response->assertSee('Pelanggan loyal');
        $response->assertSee('Bu Rina');
        $response->assertSee('2x order');
        $response->assertSee('7 galon');
        $response->assertSee('Rp 56.000');
        $response->assertSee('Pak Dede');
        $response->assertSee('1x order');
    }

    public function test_admin_can_download_csv_template_and_import_spreadsheet_while_manager_cannot(): void
    {
        $owner = $this->createAdmin('owner');
        $manager = $this->createAdmin('manager');

        $templateResponse = $this->actingAs($owner)->get(route('admin.dashboard.import-template'));
        $templateResponse->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $templateResponse->headers->get('content-type'));

        $csvDate = now()->year.'-03-10';
        $csvContent = implode("\n", [
            'Tanggal,Nama Pelanggan,No WA,Isi Ulang,Beli Kemasan,Ongkos Kirim,Metode Bayar,Status Bayar,Sumber,Catatan',
            "{$csvDate},Warung Asep,081345678901,4,1,2000,tunai,lunas,langsung,Impor uji",
        ]);

        $file = UploadedFile::fake()->createWithContent('penjualan.csv', $csvContent);

        $importResponse = $this->actingAs($owner)->post(route('admin.dashboard.import'), [
            'spreadsheet_file' => $file,
        ]);

        $importResponse->assertRedirect();
        $importResponse->assertSessionHas('success');

        $this->assertDatabaseHas('orders', [
            'customer_name' => 'Warung Asep',
            'customer_phone' => '6281345678901',
            'qty_isi_ulang' => 4,
            'qty_galon_baru' => 1,
            'quantity' => 5,
            'payment_method' => 'tunai',
            'payment_status' => 'lunas',
        ]);

        $managerFile = UploadedFile::fake()->createWithContent('penjualan-manager.csv', $csvContent);
        $managerResponse = $this->actingAs($manager)->post(route('admin.dashboard.import'), [
            'spreadsheet_file' => $managerFile,
        ]);

        $managerResponse->assertRedirect();
        $managerResponse->assertSessionHas('error');

        Expense::create([
            'category' => 'bensin',
            'amount' => 30000,
            'expense_date' => $csvDate,
            'description' => 'Bensin kurir harian',
            'created_by' => $owner->name,
        ]);

        // Dashboard memuat link menu sidebar & tombol menuju halaman Impor / ekspor terpisah
        $dashView = $this->actingAs($owner)->get(route('admin.dashboard'));
        $dashView->assertStatus(200);
        $dashView->assertSee('Impor / ekspor');
        $dashView->assertSee(route('admin.import-export.index'));
        $dashView->assertDontSee('Impor laporan bulanan');

        // Halaman khusus Impor / ekspor (/admin/impor-ekspor) menampilkan langkah impor, ekspor, riwayat impor & reset data
        $importExportView = $this->actingAs($owner)->get(route('admin.import-export.index'));
        $importExportView->assertStatus(200);
        $importExportView->assertSee('Impor / ekspor');
        $importExportView->assertSee('Impor laporan bulanan');
        $importExportView->assertSee('Unduh template');
        $importExportView->assertSee('Ekspor data');
        $importExportView->assertSee('Riwayat impor');
        $importExportView->assertSee('Reset data');
        $importExportView->assertSee('penjualan.csv');
        $importExportView->assertSee('Konfirmasi &amp; Impor', false);

        // Manager tetap bisa memantau halaman Impor/Ekspor namun tanpa kontrol unggah, konfirmasi tulis, maupun Reset data
        $managerIeView = $this->actingAs($manager)->get(route('admin.import-export.index'));
        $managerIeView->assertStatus(200);
        $managerIeView->assertSee('Riwayat impor');
        $managerIeView->assertSee('Ekspor data');
        $managerIeView->assertDontSee('Konfirmasi &amp; Impor', false);
        $managerIeView->assertDontSee('Reset data');

        // Ekspor arus kas (Pemasukan dan pengeluaran) mengembalikan CSV berisi pemasukan dan pengeluaran
        $cashflowExport = $this->actingAs($owner)->get(route('admin.reports.export', [
            'export_type' => 'cashflow',
            'date_from' => now()->year.'-01-01',
            'date_to' => now()->year.'-12-31',
        ]));
        $cashflowExport->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $cashflowExport->headers->get('content-type'));
        $csvOutput = $cashflowExport->streamedContent();
        $this->assertStringContainsString('Pemasukan', $csvOutput);
        $this->assertStringContainsString('Pengeluaran', $csvOutput);
        $this->assertStringContainsString('Warung Asep', $csvOutput);
        $this->assertStringContainsString('Bensin kurir harian', $csvOutput);
    }

    public function test_orders_page_supports_status_pills_filtering_and_one_click_workflow_transitions(): void
    {
        $owner = $this->createAdmin('owner');
        $manager = $this->createAdmin('manager');

        $newOrder = Order::create([
            'order_number' => 'TY-ORD-0012',
            'customer_name' => 'Bu Rina',
            'customer_phone' => '628111111111',
            'address' => 'Jl. Mawar No. 2',
            'product_type' => 'isi_ulang',
            'qty_isi_ulang' => 2,
            'qty_galon_baru' => 0,
            'quantity' => 2,
            'unit_price' => 8000,
            'shipping_cost' => 2000,
            'total' => 18000,
            'delivery_method' => 'diantar',
            'payment_method' => 'cod',
            'status' => 'menunggu_konfirmasi',
            'payment_status' => 'belum_dibayar',
        ]);

        $doneOrder = Order::create([
            'order_number' => 'TY-ORD-0010',
            'customer_name' => 'Warung Asep',
            'customer_phone' => '628222222222',
            'address' => 'Ambil sendiri di depot',
            'product_type' => 'isi_ulang',
            'qty_isi_ulang' => 5,
            'qty_galon_baru' => 0,
            'quantity' => 5,
            'unit_price' => 8000,
            'shipping_cost' => 0,
            'total' => 40000,
            'delivery_method' => 'ambil_sendiri',
            'payment_method' => 'qris',
            'status' => 'selesai',
            'payment_status' => 'lunas',
        ]);

        $indexResponse = $this->actingAs($owner)->get(route('admin.orders.index'));
        $indexResponse->assertStatus(200);
        $indexResponse->assertSee('+ Tambah pesanan');
        $indexResponse->assertSee('Semua (2)');
        $indexResponse->assertSee('Baru (1)');
        $indexResponse->assertSee('Selesai (1)');
        $indexResponse->assertSee('TY-ORD-0012');
        $indexResponse->assertSee('Tandai Diproses');
        $indexResponse->assertSee('Ubah');
        $indexResponse->assertSee('Hapus');

        // Filter status=baru menampilkan pesanan baru dan menyembunyikan yang selesai
        $baruFilter = $this->actingAs($owner)->get(route('admin.orders.index', ['status' => 'baru']));
        $baruFilter->assertStatus(200);
        $baruFilter->assertSee('TY-ORD-0012');
        $baruFilter->assertDontSee('TY-ORD-0010');

        // Transisi satu klik dari Baru -> Diproses -> Diantar -> Selesai beserta pencatatan jam real-time
        $this->actingAs($owner)
            ->post(route('admin.orders.quick-status', $newOrder), ['status' => 'diproses'])
            ->assertSessionHas('success');
        $this->assertEquals('diproses', $newOrder->fresh()->status);
        $this->assertNotNull($newOrder->fresh()->processed_at);

        $afterProcess = $this->actingAs($owner)->get(route('admin.orders.index'));
        $afterProcess->assertSee('Tandai Diantar');

        $this->actingAs($owner)
            ->post(route('admin.orders.quick-status', $newOrder), ['status' => 'dikirim'])
            ->assertSessionHas('success');
        $this->assertEquals('dikirim', $newOrder->fresh()->status);
        $this->assertNotNull($newOrder->fresh()->shipped_at);

        $this->actingAs($owner)
            ->post(route('admin.orders.quick-status', $newOrder), ['status' => 'selesai'])
            ->assertSessionHas('success');
        $this->assertEquals('selesai', $newOrder->fresh()->status);
        $this->assertNotNull($newOrder->fresh()->completed_at);

        // Periksa halaman detail pesanan menampilkan timeline dan simbol aksi
        $showPage = $this->actingAs($owner)->get(route('admin.orders.show', $newOrder));
        $showPage->assertOk();
        $showPage->assertSee('ord-status-timeline');
        $showPage->assertSee('1. Dibuat');
        $showPage->assertSee('2. Diproses');
        $showPage->assertSee('4. Selesai');
        $showPage->assertSee('Cetak nota');
        $showPage->assertSee('Ubah');
        $showPage->assertSee('Hapus');

        // Manager tetap Read-Only: tombol tulis tidak tampil & aksi ubah status ditolak
        $managerIndex = $this->actingAs($manager)->get(route('admin.orders.index'));
        $managerIndex->assertStatus(200);
        $managerIndex->assertDontSee('+ Tambah pesanan');
        $managerIndex->assertDontSee('Tandai Diproses');
        $managerIndex->assertSee('Detail');

        $this->actingAs($manager)
            ->post(route('admin.orders.quick-status', $doneOrder), ['status' => 'diproses'])
            ->assertSessionHas('error');
    }

    public function test_orders_index_features_numbering_unpaid_pill_receipt_modal_and_receive_payment(): void
    {
        $owner = $this->createAdmin('owner');

        $unpaidOrder = Order::create([
            'order_number' => 'TY-ORD-8801',
            'customer_name' => 'Pak Joko',
            'customer_phone' => '6281234567899',
            'address' => 'Jl. Merpati No. 12',
            'product_type' => 'isi_ulang',
            'qty_isi_ulang' => 2,
            'qty_galon_baru' => 0,
            'quantity' => 2,
            'unit_price' => 7000,
            'shipping_cost' => 2000,
            'total' => 16000,
            'delivery_method' => 'diantar',
            'payment_method' => 'piutang',
            'status' => 'diproses',
            'payment_status' => 'belum_dibayar',
        ]);

        $paidOrder = Order::create([
            'order_number' => 'TY-ORD-8802',
            'customer_name' => 'Ibu Siti',
            'customer_phone' => '6281234567888',
            'address' => 'Jl. Kenanga No. 5',
            'product_type' => 'isi_ulang',
            'qty_isi_ulang' => 1,
            'qty_galon_baru' => 0,
            'quantity' => 1,
            'unit_price' => 7000,
            'shipping_cost' => 0,
            'total' => 7000,
            'delivery_method' => 'ambil_sendiri',
            'payment_method' => 'tunai',
            'status' => 'selesai',
            'payment_status' => 'lunas',
        ]);

        $response = $this->actingAs($owner)->get(route('admin.orders.index'));
        $response->assertStatus(200);

        // 1. Kolom No dan nomor urut dari awal sampai akhir
        $response->assertSee('>No<', false);
        $response->assertSee('TY-ORD-8801');
        $response->assertSee('TY-ORD-8802');

        // 2. Pill filter status Piutang
        $response->assertSee('Piutang (1)');

        // 3. Status pembayaran piutang terlihat jelas pada baris
        $response->assertSee('Piutang');
        $response->assertSee('Lunas');

        // 4. Tombol Terima bayar pada pesanan yang belum lunas
        $response->assertSee('Terima bayar');

        // 5. Tombol Nota dan elemen modal nota struk thermal
        $response->assertSee('Nota');
        $response->assertSee('ord-btn-receipt');
        $response->assertSee('orderNotaModal');
        $response->assertSee('TOYA+');
        $response->assertSee('Mata Air Pegunungan');
        $response->assertSee('Cetak nota');

        // 6. Tombol Ubah dan Hapus dengan accessibility label / sr-only
        $response->assertSee('Ubah');
        $response->assertSee('Hapus');

        // 7. Caption Baru-baru ini order telah dihilangkan
        $response->assertDontSee('Baru-baru ini order:');

        // 8. Filter Belum lunas hanya menampilkan order yang belum lunas
        $filterUnpaid = $this->actingAs($owner)->get(route('admin.orders.index', ['status' => 'belum_lunas']));
        $filterUnpaid->assertStatus(200);
        $filterUnpaid->assertSee('TY-ORD-8801');
        $filterUnpaid->assertDontSee('TY-ORD-8802');

        // 9. Tombol Terima bayar mengeksekusi pelunasan order via POST /admin/pesanan/{order}/pembayaran
        $payResponse = $this->actingAs($owner)->post(route('admin.orders.payment', $unpaidOrder), [
            'payment_status' => 'lunas',
            'payment_method' => 'transfer',
            'payment_notes' => 'Pelunasan via transfer dari modal terima bayar',
        ]);
        $payResponse->assertRedirect();

        $this->assertEquals('lunas', $unpaidOrder->fresh()->payment_status);
        $this->assertEquals('transfer', $unpaidOrder->fresh()->payment_method);
    }

    public function test_customers_page_displays_segments_sorting_and_followup_actions(): void
    {
        $owner = $this->createAdmin('owner');
        $manager = $this->createAdmin('manager');

        $twoDaysAgo = now()->subDays(2);
        Customer::create([
            'name' => 'Bu Rina',
            'phone' => '6281234567801',
            'service_area' => 'Dusun 1',
            'address' => 'Jl. Mawar No. 1',
            'total_orders' => 5,
            'total_spent' => 80000,
        ]);

        for ($i = 1; $i <= 5; $i++) {
            Order::create([
                'order_number' => 'TY-CUST-L'.$i,
                'customer_name' => 'Bu Rina',
                'customer_phone' => '6281234567801',
                'service_area' => 'Dusun 1',
                'address' => 'Jl. Mawar No. 1',
                'product_type' => 'isi_ulang',
                'qty_isi_ulang' => 2,
                'qty_galon_baru' => 0,
                'quantity' => 2,
                'unit_price' => 8000,
                'shipping_cost' => 0,
                'total' => 16000,
                'delivery_method' => 'diantar',
                'payment_method' => 'cod',
                'status' => 'selesai',
                'payment_status' => 'lunas',
            ]);
        }
        Order::where('customer_phone', '6281234567801')->update([
            'created_at' => $twoDaysAgo,
            'updated_at' => $twoDaysAgo,
        ]);

        Customer::create([
            'name' => 'Pak Budi',
            'phone' => '6281322004412',
            'service_area' => 'Dusun 2',
            'address' => 'Jl. Melati No. 4',
            'total_orders' => 1,
            'total_spent' => 32000,
        ]);

        Order::create([
            'order_number' => 'TY-CUST-A1',
            'customer_name' => 'Pak Budi',
            'customer_phone' => '6281322004412',
            'service_area' => 'Dusun 2',
            'address' => 'Jl. Melati No. 4',
            'product_type' => 'isi_ulang',
            'qty_isi_ulang' => 4,
            'qty_galon_baru' => 0,
            'quantity' => 4,
            'unit_price' => 8000,
            'shipping_cost' => 0,
            'total' => 32000,
            'delivery_method' => 'diantar',
            'payment_method' => 'transfer',
            'status' => 'selesai',
            'payment_status' => 'lunas',
        ]);

        Customer::create([
            'name' => 'Ibu Sari',
            'phone' => '6285710103345',
            'service_area' => 'Dusun 3',
            'address' => 'Jl. Anggrek No. 8',
            'total_orders' => 0,
            'total_spent' => 0,
        ]);

        $indexResponse = $this->actingAs($owner)->get(route('admin.customers.index'));
        $indexResponse->assertStatus(200);
        $indexResponse->assertSee('+ Tambah pelanggan');
        $indexResponse->assertSee('Total pelanggan');
        $indexResponse->assertSee('Pelanggan loyal');
        $indexResponse->assertSee('Semua (3)');
        $indexResponse->assertSee('Loyal (1)');
        $indexResponse->assertSee('Aktif (1)');
        $indexResponse->assertSee('Perlu follow-up (1)');
        $indexResponse->assertSee('No');
        $indexResponse->assertSee('Alamat Detail');
        $indexResponse->assertSee('Jl. Mawar No. 1');
        $indexResponse->assertSee('Bu Rina');
        $indexResponse->assertSee('0812-3456-7801');
        $indexResponse->assertSee('2 hari lalu');
        $indexResponse->assertSee('Chat WhatsApp');
        $indexResponse->assertSee('cust-btn-icon-edit', false);
        $indexResponse->assertSee('cust-btn-icon-delete', false);
        $indexResponse->assertSee('Ubah');
        $indexResponse->assertSee('Hapus');

        $loyalOnly = $this->actingAs($owner)->get(route('admin.customers.index', ['segment' => 'loyal']));
        $loyalOnly->assertStatus(200);
        $loyalOnly->assertSee('Bu Rina');
        $loyalOnly->assertDontSee('Pak Budi');
        $loyalOnly->assertDontSee('Ibu Sari');

        $followUpOnly = $this->actingAs($owner)->get(route('admin.customers.index', ['segment' => 'follow_up']));
        $followUpOnly->assertStatus(200);
        $followUpOnly->assertSee('Ibu Sari');
        $followUpOnly->assertDontSee('Bu Rina');

        $searchPhone = $this->actingAs($owner)->get(route('admin.customers.index', ['q' => '0812-3456']));
        $searchPhone->assertStatus(200);
        $searchPhone->assertSee('Bu Rina');
        $searchPhone->assertDontSee('Ibu Sari');

        $managerResponse = $this->actingAs($manager)->get(route('admin.customers.index'));
        $managerResponse->assertStatus(200);
        $managerResponse->assertDontSee('+ Tambah pelanggan');
        $managerResponse->assertDontSee('title="Ubah Pelanggan"', false);
        $managerResponse->assertDontSee('title="Hapus Pelanggan"', false);
        $managerResponse->assertDontSee('Hapus');
        $managerResponse->assertSee('Chat WhatsApp');
    }

    public function test_reports_page_renders_yearly_charts_monthly_recap_and_monthly_tab_accurately(): void
    {
        $admin = $this->createAdmin('owner');
        $manager = $this->createAdmin('manager');
        $year = now()->year;
        $janDate = now()->startOfYear()->addDays(9);
        $febDate = now()->startOfYear()->addMonth()->addDays(4);

        $cust1 = Customer::create([
            'name' => 'Bu Rina',
            'phone' => '628111222333',
            'address' => 'Dusun 1',
        ]);
        Customer::where('id', $cust1->id)->update(['created_at' => $janDate, 'updated_at' => $janDate]);

        $order1 = Order::create([
            'order_number' => 'TY-REP-001',
            'customer_name' => 'Bu Rina',
            'customer_phone' => '628111222333',
            'address' => 'Dusun 1',
            'product_type' => 'isi_ulang',
            'qty_isi_ulang' => 10,
            'qty_galon_baru' => 0,
            'quantity' => 10,
            'unit_price' => 8000,
            'shipping_cost' => 0,
            'total' => 80000,
            'delivery_method' => 'diantar',
            'payment_method' => 'cod',
            'status' => 'selesai',
            'payment_status' => 'lunas',
            'paid_amount' => 80000,
        ]);
        Order::where('id', $order1->id)->update(['created_at' => $janDate, 'updated_at' => $janDate]);

        $order2 = Order::create([
            'order_number' => 'TY-REP-002',
            'customer_name' => 'Pak Dede',
            'customer_phone' => '628222333444',
            'address' => 'Dusun 2',
            'product_type' => 'galon_baru',
            'qty_isi_ulang' => 0,
            'qty_galon_baru' => 2,
            'quantity' => 2,
            'unit_price' => 50000,
            'shipping_cost' => 0,
            'total' => 100000,
            'delivery_method' => 'ambil_sendiri',
            'payment_method' => 'transfer',
            'status' => 'selesai',
            'payment_status' => 'lunas',
            'paid_amount' => 100000,
        ]);
        Order::where('id', $order2->id)->update(['created_at' => $janDate, 'updated_at' => $janDate]);

        $order3 = Order::create([
            'order_number' => 'TY-REP-003',
            'customer_name' => 'Warung Asep',
            'customer_phone' => '628333444555',
            'address' => 'Dusun 3',
            'product_type' => 'isi_ulang',
            'qty_isi_ulang' => 5,
            'qty_galon_baru' => 0,
            'quantity' => 5,
            'unit_price' => 8000,
            'shipping_cost' => 0,
            'total' => 40000,
            'delivery_method' => 'diantar',
            'payment_method' => 'qris',
            'status' => 'selesai',
            'payment_status' => 'lunas',
            'paid_amount' => 40000,
        ]);
        Order::where('id', $order3->id)->update(['created_at' => $febDate, 'updated_at' => $febDate]);

        Expense::create([
            'category' => 'Operasional',
            'amount' => 45000,
            'expense_date' => $janDate->toDateString(),
            'description' => 'Biaya isi ulang tangki',
            'created_by' => $admin->name,
        ]);

        // Tab default: Ringkasan tahun
        $yearlyResponse = $this->actingAs($admin)->get(route('admin.reports.index', ['year' => $year]));
        $yearlyResponse->assertStatus(200);
        $yearlyResponse->assertSee('Ringkasan tahun '.$year);
        $yearlyResponse->assertSee('Ekspor Excel');
        $yearlyResponse->assertSee('Laporan bulanan');
        $yearlyResponse->assertSee('Total pemasukan');
        $yearlyResponse->assertSee('Total pengeluaran');
        $yearlyResponse->assertSee('Laba bersih');
        $yearlyResponse->assertSee('Galon terjual');
        $yearlyResponse->assertSee('Pelanggan baru');
        $yearlyResponse->assertSee('Rata rata pemasukan');
        $yearlyResponse->assertSee('Pemasukan dan pengeluaran per bulan');
        $yearlyResponse->assertSee('rep-real-val');
        $yearlyResponse->assertSee('#1d6fe8', false);
        $yearlyResponse->assertSee('#f96b27', false);
        $yearlyResponse->assertSee('Laba bersih per bulan');
        $yearlyResponse->assertSee('rep-profit-real-val');
        $yearlyResponse->assertDontSee('profitAreaGradient');
        $yearlyResponse->assertSee('Komposisi pengeluaran');
        $yearlyResponse->assertSee('rep-expense-comp-row');
        $yearlyResponse->assertSee('Rp 45.000');
        $yearlyResponse->assertDontSee('Pemasukan per produk');
        $yearlyResponse->assertDontSee('Metode pembayaran');
        $yearlyResponse->assertSee('Rekap per bulan');
        $yearlyResponse->assertSee('Lihat');
        $yearlyResponse->assertSee('Laporan Penjualan & Keuangan TOYA+');

        // Tab bulanan dari tombol Lihat Januari
        $monthlyResponse = $this->actingAs($admin)->get(route('admin.reports.index', [
            'tab' => 'monthly',
            'year' => $year,
            'period' => 'custom',
            'date_from' => $janDate->copy()->startOfMonth()->toDateString(),
            'date_to' => $janDate->copy()->endOfMonth()->toDateString(),
        ]));
        $monthlyResponse->assertStatus(200);
        $monthlyResponse->assertSee('Total Nilai Penjualan');
        $monthlyResponse->assertSee('Pencatatan Pengeluaran Operasional');
        $monthlyResponse->assertSee('+ Input Pengeluaran Baru');
        $monthlyResponse->assertSee('TY-REP-001');
        $monthlyResponse->assertSee('Biaya isi ulang tangki');

        // Manager mode baca saja pada tab bulanan tidak melihat aksi tulis pengeluaran
        $managerMonthly = $this->actingAs($manager)->get(route('admin.reports.index', [
            'tab' => 'monthly',
            'year' => $year,
            'period' => 'custom',
            'date_from' => $janDate->copy()->startOfMonth()->toDateString(),
            'date_to' => $janDate->copy()->endOfMonth()->toDateString(),
        ]));
        $managerMonthly->assertStatus(200);
        $managerMonthly->assertDontSee('+ Input Pengeluaran Baru');
        $managerMonthly->assertDontSee('Hapus');
    }

    public function test_products_and_stock_sidebar_page_and_role_permissions(): void
    {
        $owner = $this->createAdmin('owner');
        $staff = $this->createAdmin('staff');
        $manager = $this->createAdmin('manager');

        // Sidebar menampilkan menu "Inventaris galon" menuju halaman khusus
        $dash = $this->actingAs($owner)->get(route('admin.dashboard'));
        $dash->assertStatus(200);
        $dash->assertSee('Inventaris galon');
        $dash->assertSee(route('admin.products-stock.index'), false);
        $dash->assertSee('Pengaturan');

        // Rute /admin/produk & /admin/stok mengarah ke halaman Produk dan stok
        $this->actingAs($owner)
            ->get(route('admin.products.index'))
            ->assertRedirect(route('admin.products-stock.index'));

        $this->actingAs($owner)
            ->get(route('admin.stock.index'))
            ->assertRedirect(route('admin.products-stock.index'));

        // Halaman Produk dan stok menampilkan Pencatatan Inventaris Galon, Inventaris Galon Fisik, dan Riwayat Mutasi Galon
        $psPage = $this->actingAs($owner)->get(route('admin.products-stock.index'));
        $psPage->assertStatus(200);
        $psPage->assertSee('Pencatatan Inventaris Galon');
        $psPage->assertDontSee('Simpan harga');
        $psPage->assertSee('Inventaris Galon Fisik');
        $psPage->assertSee('Galon Terisi di Depot');
        $psPage->assertSee('Galon Kosong di Depot');
        $psPage->assertSee('Sedang Dipinjam / Dititipkan di Luar');
        $psPage->assertSee('Aktivitas / Mutasi Galon');
        $psPage->assertSee('Catat Inventaris Galon');
        $psPage->assertSee('Riwayat Mutasi Galon');

        // Simpan harga & ongkir memperbarui produk dan pengaturan
        $this->actingAs($owner)->post(route('admin.products-stock.prices'), [
            'price_isi_ulang' => 8500,
            'price_galon_baru' => 42000,
            'base_shipping_cost' => 2500,
        ])->assertRedirect();

        $this->assertSame(8500, Order::currentPriceIsiUlang());
        $this->assertSame(42000, Order::currentPriceGalonBaru());
        $this->assertSame(2500, Order::baseShippingCost());

        // Catat perubahan stok (Pengisian galon di depot 15 galon) menambah stok siap dijual & riwayat stok
        $this->actingAs($staff)->post(route('admin.products-stock.mutate'), [
            'event_type' => 'galon_diisi',
            'quantity' => 15,
        ])->assertRedirect();

        $afterMutate = $this->actingAs($owner)->get(route('admin.products-stock.index'));
        $afterMutate->assertSee('Pengisian galon di depot');
        $afterMutate->assertSee('15 galon');

        // Ubah stok langsung memperbarui jumlah fisik siap dijual & galon kosong
        $this->actingAs($owner)->post(route('admin.products-stock.direct-update'), [
            'stock_water_ready' => 150,
            'stock_empty_gallons' => 90,
        ])->assertRedirect();

        $this->assertSame(150, (int) Setting::getValue('stock_water_ready'));
        $this->assertSame(90, (int) Setting::getValue('stock_empty_gallons'));

        $afterDirect = $this->actingAs($owner)->get(route('admin.products-stock.index'));
        $afterDirect->assertSee('150 galon');
        $afterDirect->assertSee('90 galon');

        // Kirim galon ke agen dari Produk dan stok mengupdate stok & galon bulan ini agen
        $testAgent = Agent::create([
            'name' => 'Agen Mitra Sejahtera',
            'phone' => '0899-1122-3344',
            'special_price' => 6000,
            'monthly_gallons' => 20,
            'debt' => 0,
            'is_active' => true,
        ]);

        $this->actingAs($staff)->post(route('admin.products-stock.mutate'), [
            'event_type' => 'kirim_agen',
            'quantity' => 10,
            'agent_id' => $testAgent->id,
        ])->assertRedirect();

        $this->assertSame(30, (int) $testAgent->fresh()->monthly_gallons);

        // Ubah langsung galon bulan ini agen dari form ubah stok
        $this->actingAs($owner)->post(route('admin.products-stock.direct-update'), [
            'stock_water_ready' => 140,
            'stock_empty_gallons' => 90,
            'agent_gallons' => [
                $testAgent->id => 50,
            ],
        ])->assertRedirect();

        $this->assertSame(50, (int) $testAgent->fresh()->monthly_gallons);

        // Staff tetap dapat mengakses tab Produk & Stok di Pengaturan tanpa tab Toko & Akun
        $staffDefault = $this->actingAs($staff)->get(route('admin.settings.index', ['tab' => 'umum']));
        $staffDefault->assertStatus(200);
        $staffDefault->assertDontSee('Manajemen Akun Pengguna');
        $staffDefault->assertDontSee('Simpan Pengaturan Website');
        $staffDefault->assertSee('Daftar Produk');

        // Staff boleh melakukan mutasi stok
        $this->actingAs($staff)->post(route('admin.stock.adjust'), [
            'stock_type' => 'air_siap_jual',
            'movement_type' => 'masuk',
            'quantity' => 10,
            'description' => 'Produksi pagi uji coba',
        ])->assertRedirect();

        // Manager tetap Read-Only pada Produk dan stok serta Pengaturan
        $managerPs = $this->actingAs($manager)->get(route('admin.products-stock.index'));
        $managerPs->assertStatus(200);
        $managerPs->assertSee('Inventaris Galon Fisik');
        $managerPs->assertDontSee('Simpan harga');
        $managerPs->assertDontSee('Catat Inventaris Galon');

        $managerUmum = $this->actingAs($manager)->get(route('admin.settings.index'));
        $managerUmum->assertStatus(200);
        $managerUmum->assertDontSee('Simpan Pengaturan Website');
    }

    public function test_staff_attendance_and_logbook_features_and_sidebar(): void
    {
        $owner = $this->createAdmin('owner');
        $staff = $this->createAdmin('staff');

        // Sidebar menampilkan Presensi staff dan Logbook
        $dash = $this->actingAs($owner)->get(route('admin.dashboard'));
        $dash->assertStatus(200);
        $dash->assertSee('Presensi staff');
        $dash->assertSee(route('admin.attendance.index'), false);
        $dash->assertSee('Logbook');
        $dash->assertSee(route('admin.logbook.index'), false);

        // Halaman Presensi Staff
        $attPage = $this->actingAs($owner)->get(route('admin.attendance.index'));
        $attPage->assertStatus(200);
        $attPage->assertSee('Presensi Staff');
        $attPage->assertSee('Total Staff Aktif');
        $attPage->assertSee('Presensi Harian');
        $attPage->assertSee('Rekap Riwayat');

        // Catat presensi cepat untuk staff
        $this->actingAs($owner)->post(route('admin.attendance.quick'), [
            'staff_name' => 'Dedi',
            'role_title' => 'Pengantar',
            'date' => now()->toDateString(),
            'status' => 'hadir',
        ])->assertRedirect();

        $afterAtt = $this->actingAs($owner)->get(route('admin.attendance.index'));
        $afterAtt->assertSee('Dedi');
        $afterAtt->assertSee('Hadir');

        // Halaman Logbook harian
        $logPage = $this->actingAs($owner)->get(route('admin.logbook.index'));
        $logPage->assertStatus(200);
        $logPage->assertSee('Logbook harian');
        $logPage->assertSee('Isi logbook hari ini');
        $logPage->assertSee('Riwayat logbook');
        $logPage->assertSee('Catatan Logbook');

        // Tambah catatan logbook operasional harian beserta kendala lapangan
        $this->actingAs($staff)->post(route('admin.activity.note'), [
            'user_name' => 'Dedi',
            'category' => 'Pemeliharaan Mesin & Filter RO',
            'description' => 'Penggantian filter sedimen 5 mikron dan backwash membran RO berjalan lancar.',
            'obstacle' => 'Jalan licin, antar terlambat',
        ])->assertRedirect();

        $afterLog = $this->actingAs($owner)->get(route('admin.logbook.index'));
        $afterLog->assertSee('Pemeliharaan Mesin &amp; Filter RO', false);
        $afterLog->assertSee('Penggantian filter sedimen 5 mikron');
        $afterLog->assertSee('Jalan licin, antar terlambat');

        // Ekspor data logbook ke CSV
        $exportRes = $this->actingAs($owner)->get(route('admin.logbook.export'));
        $exportRes->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $exportRes->headers->get('content-type'));

        // Hapus catatan logbook harian oleh owner berhasil
        $logEntry = ActivityLog::where('module', 'logbook')->first();
        $this->assertNotNull($logEntry);

        $deleteRes = $this->actingAs($owner)->delete(route('admin.logbook.destroy', $logEntry));
        $deleteRes->assertRedirect();
        $deleteRes->assertSessionHas('success', 'Catatan logbook berhasil dihapus.');
        $this->assertDatabaseMissing('activity_logs', ['id' => $logEntry->id]);

        // Manager tidak diizinkan menghapus (read-only)
        $manager = $this->createAdmin('manager');
        $anotherLog = ActivityLog::create([
            'module' => 'logbook',
            'action' => 'Pengantaran galon',
            'description' => 'Antar pesanan ke warung.',
        ]);
        $managerDelRes = $this->actingAs($manager)->delete(route('admin.logbook.destroy', $anotherLog));
        $managerDelRes->assertRedirect();
        $managerDelRes->assertSessionHas('error');
        $this->assertDatabaseHas('activity_logs', ['id' => $anotherLog->id]);

        // Sidebar staf sesuai tampilan referensi: tanpa Pelanggan dan Kas harian
        $staff->update(['name' => 'Dedi']);
        $staffPage = $this->actingAs($staff)->get(route('admin.orders.index'));
        $staffPage->assertOk();
        $staffPage->assertSee('Dedi Staf');
        $staffPage->assertSee('OPERASIONAL');
        $staffPage->assertSee('Pengantar');
        $staffPage->assertSee('Presensi');
        $staffPage->assertSee('DATA');
        $staffPage->assertSee('Pesanan');
        $staffPage->assertDontSee(route('admin.customers.index'), false);
        $staffPage->assertSee('Agen');
        $staffPage->assertSee('LAPORAN DAN CATATAN');
        $staffPage->assertDontSee(route('admin.expenses.index'), false);
        $staffPage->assertSee('Logbook harian');
        $staffPage->assertSee('Ganti ke Staf (Dedi)');
        $staffPage->assertSee('Keluar');
        $staffPage->assertDontSee('Produk dan stok');

        // Fitur beralih peran cepat (quick switch-role)
        $switchRes = $this->actingAs($owner)->post(route('admin.switch-role'), [
            'target_role' => 'staff',
        ]);
        $switchRes->assertRedirect(route('admin.orders.index'));
        $this->assertTrue(auth()->user()->isStaff());

        // Sidebar kasir sesuai tampilan referensi
        $kasir = $this->createAdmin('kasir');
        $kasir->update(['name' => 'Rini']);
        $kasirPage = $this->actingAs($kasir)->get(route('admin.kasir.index'));
        $kasirPage->assertOk();
        $kasirPage->assertSee('Rini Kasir');
        $kasirPage->assertSee('OPERASIONAL');
        $kasirPage->assertSee('Kasir');
        $kasirPage->assertSee('DATA');
        $kasirPage->assertSee('Pesanan');
        $kasirPage->assertSee('Pelanggan');
        $kasirPage->assertSee('LAPORAN DAN CATATAN');
        $kasirPage->assertSee('Kas harian');
        $kasirPage->assertSee('Ganti ke Kasir (Rini)');
        $kasirPage->assertSee('Keluar');
        $kasirPage->assertSee('Prototipe dengan data contoh');
        $kasirPage->assertDontSee('Pengantar');
        $kasirPage->assertSee('Presensi');
        $kasirPage->assertDontSee('Produk dan stok');
        $kasirPage->assertDontSee('Agen');
        $kasirPage->assertSee('Logbook harian');
        $kasirPage->assertDontSee(route('admin.expenses.index'), false);

        // Beralih peran ke kasir membuka halaman kasir
        $switchKasir = $this->actingAs($owner)->post(route('admin.switch-role'), [
            'target_role' => 'kasir',
        ]);
        $switchKasir->assertRedirect(route('admin.kasir.index'));
        $this->assertTrue(auth()->user()->isKasir());
    }

    public function test_agent_retailer_page_crud_and_kpis(): void
    {
        $owner = $this->createAdmin('owner');
        $staff = $this->createAdmin('staff');

        // Buka halaman agen: menampilkan KPI, banner bantuan, dan daftar agen pengecer
        $page = $this->actingAs($owner)->get(route('admin.agents.index'));
        $page->assertStatus(200);
        $page->assertSee('Daftar agen (pengecer) dengan harga khusus per galon.');
        $page->assertSee('Butuh bantuan? Tekan di sini');
        $page->assertSee('Jumlah agen');
        $page->assertSee('Galon bulan ini');
        $page->assertSee('Piutang agen');
        $page->assertSee('+ Tambah agen');
        $page->assertSee('Warung Asep');
        $page->assertSee('Toko Berkah');
        $page->assertSee('Warung Bu Eha');
        $page->assertSee('Kios Jaya');
        $page->assertSee('228 galon');
        $page->assertSee('Rp 85.000');

        // Tambah agen baru (dengan format titik pada input harga khusus)
        $this->actingAs($owner)->post(route('admin.agents.store'), [
            'name' => 'Kios Barokah Pak Slamet',
            'phone' => '0819-2000-8899',
            'service_area' => 'Dusun 4',
            'special_price' => '6.500',
            'monthly_gallons' => 30,
            'debt' => 0,
        ])->assertRedirect();

        $afterAdd = $this->actingAs($owner)->get(route('admin.agents.index'));
        $afterAdd->assertSee('Kios Barokah Pak Slamet');
        $afterAdd->assertSee('0819-2000-8899');
        $afterAdd->assertSee('Rp 6.500');

        // Ubah data agen (dengan format titik pada harga khusus & utang)
        $agent = Agent::where('name', 'Kios Barokah Pak Slamet')->firstOrFail();
        $this->actingAs($staff)->put(route('admin.agents.update', $agent), [
            'name' => 'Kios Barokah Pak Slamet (Jaya)',
            'phone' => '0819-2000-8899',
            'service_area' => 'Dusun 4',
            'special_price' => '6.000',
            'monthly_gallons' => 45,
            'debt' => '20.000',
        ])->assertRedirect();

        $afterEdit = $this->actingAs($owner)->get(route('admin.agents.index'));
        $afterEdit->assertSee('Kios Barokah Pak Slamet (Jaya)');
        $afterEdit->assertSee('Rp 20.000');

        // Hapus agen
        $this->actingAs($owner)->delete(route('admin.agents.destroy', $agent))->assertRedirect();
        $this->actingAs($owner)->get(route('admin.agents.index'))->assertDontSee('Kios Barokah Pak Slamet (Jaya)');

        // Hapus semua agen bawaan dan pastikan benar-benar kosong dan tidak muncul lagi
        Agent::query()->delete();
        $emptyPage = $this->actingAs($owner)->get(route('admin.agents.index'));
        $emptyPage->assertOk();
        $emptyPage->assertSee('Belum ada data agen');
        $this->assertSame(0, Agent::count());
    }

    public function test_reordered_csv_cashflow_and_xlsx_import_flow_updates_dashboard_and_reports(): void
    {
        $owner = $this->createAdmin('owner');
        $year = now()->year;
        $orderDate = "{$year}-11-01";

        // 1. Format pesanan dengan kolom No Order & No HP berbeda posisi (sering gagal pada parser statis)
        $reorderedCsv = implode("\n", [
            "\xEF\xBB\xBFTanggal;No. Pesanan;Pelanggan;No. HP;Produk;Jumlah;Antar / Ambil;Metode Bayar;Status;Ongkos Kirim",
            "{$orderDate};ORD-1869;Bu Rina;081264737100;Isi Ulang;2;Diantar;COD;Lunas;2000",
        ]);

        $csvFile = UploadedFile::fake()->createWithContent('rekap-pesanan.csv', $reorderedCsv);
        $previewResp = $this->actingAs($owner)->postJson(route('admin.dashboard.import-preview'), [
            'spreadsheet_file' => $csvFile,
        ]);
        $previewResp->assertStatus(200)
            ->assertJsonPath('ok', true)
            ->assertJsonPath('income_count', 1)
            ->assertJsonPath('total_gallons', 2)
            ->assertJsonPath('estimated_income', 18000);

        $importResp = $this->actingAs($owner)->post(route('admin.dashboard.import'), [
            'spreadsheet_file' => UploadedFile::fake()->createWithContent('rekap-pesanan.csv', $reorderedCsv),
        ]);
        $importResp->assertRedirect();
        $importResp->assertSessionHas('success');
        $importResp->assertSessionHas('imported_report_url');

        $this->assertDatabaseHas('orders', [
            'order_number' => 'ORD-1869',
            'customer_name' => 'Bu Rina',
            'customer_phone' => '6281264737100',
            'qty_isi_ulang' => 2,
            'qty_galon_baru' => 0,
            'shipping_cost' => 2000,
            'total' => 18000,
            'payment_method' => 'cod',
            'payment_status' => 'lunas',
            'status' => 'selesai',
        ]);

        // 2. Format laporan arus kas (Pemasukan + Pengeluaran dalam satu file CSV)
        $cashflowDate = "{$year}-10-15";
        $cashflowCsv = implode("\n", [
            'Tanggal,Jenis,Keterangan / Pelanggan,Jumlah Galon,Nominal (Rp),Metode / Kategori',
            "{$cashflowDate},Pemasukan,Pak Dede,5,40000,Transfer Bank (Sudah Lunas)",
            "{$cashflowDate},Pengeluaran,Isi ulang tangki air,0,-150000,Pembelian Stok Air",
        ]);

        $cashflowImport = $this->actingAs($owner)->post(route('admin.dashboard.import'), [
            'spreadsheet_file' => UploadedFile::fake()->createWithContent('arus-kas-okt.csv', $cashflowCsv),
        ]);
        $cashflowImport->assertRedirect();
        $cashflowImport->assertSessionHas('success');

        $this->assertDatabaseHas('orders', [
            'customer_name' => 'Pak Dede',
            'quantity' => 5,
            'total' => 40000,
            'payment_method' => 'transfer',
        ]);
        $this->assertDatabaseHas('expenses', [
            'category' => 'stok_air',
            'amount' => 150000,
            'description' => 'Isi ulang tangki air',
        ]);

        // 3. Impor file Excel .xlsx asli (tanpa library eksternal)
        $xlsxPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'toya-test-'.uniqid().'.xlsx';
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($xlsxPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) === true);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Sheet1" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>');
        $sheetXml = '<?xml version="1.0" encoding="UTF-8"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'
            .'<row r="1">'
            .'<c r="A1" t="inlineStr"><is><t>Tanggal</t></is></c>'
            .'<c r="B1" t="inlineStr"><is><t>Nama Pelanggan</t></is></c>'
            .'<c r="C1" t="inlineStr"><is><t>No WA</t></is></c>'
            .'<c r="D1" t="inlineStr"><is><t>Isi Ulang</t></is></c>'
            .'<c r="E1" t="inlineStr"><is><t>Total</t></is></c>'
            .'</row>'
            .'<row r="2">'
            .'<c r="A2" t="inlineStr"><is><t>'.$year.'-09-10</t></is></c>'
            .'<c r="B2" t="inlineStr"><is><t>Ibu Sari Excel</t></is></c>'
            .'<c r="C2" t="inlineStr"><is><t>085710103345</t></is></c>'
            .'<c r="D2"><v>4</v></c>'
            .'<c r="E2"><v>32000</v></c>'
            .'</row>'
            .'</sheetData></worksheet>';
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
        $zip->close();

        try {
            $xlsxUpload = new UploadedFile(
                $xlsxPath,
                'laporan-september.xlsx',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                null,
                true
            );
            $xlsxResp = $this->actingAs($owner)->post(route('admin.dashboard.import'), [
                'spreadsheet_file' => $xlsxUpload,
            ]);
            $xlsxResp->assertRedirect();
            $xlsxResp->assertSessionHas('success');

            $this->assertDatabaseHas('orders', [
                'customer_name' => 'Ibu Sari Excel',
                'customer_phone' => '6285710103345',
                'qty_isi_ulang' => 4,
                'total' => 32000,
            ]);
        } finally {
            @unlink($xlsxPath);
        }

        // 4. Pastikan seluruh hasil impor tampil akurat di Dashboard & Laporan (Total Pemasukan = 90.000, Pengeluaran = 150.000, 11 galon)
        $dashView = $this->actingAs($owner)->get(route('admin.dashboard', ['year' => $year]));
        $dashView->assertStatus(200);
        $dashView->assertSee('Rp 90.000');
        $dashView->assertSee('Rp 150.000');
        $dashView->assertSee('ORD-1869');

        $ieView = $this->actingAs($owner)->get(route('admin.import-export.index', ['year' => $year]));
        $ieView->assertStatus(200);
        $ieView->assertSee('laporan-september.xlsx');

        $reportYearly = $this->actingAs($owner)->get(route('admin.reports.index', ['year' => $year]));
        $reportYearly->assertStatus(200);
        $reportYearly->assertSee('Rp 90.000');
        $reportYearly->assertSee('Rp 150.000');
        $reportYearly->assertSee('Rp 18.000'); // Rekap bulan November
        $reportYearly->assertSee('Rp 40.000'); // Rekap bulan Oktober
        $reportYearly->assertSee('Rp 32.000'); // Rekap bulan September

        $reportMonthlyNov = $this->actingAs($owner)->get(route('admin.reports.index', [
            'tab' => 'monthly',
            'year' => $year,
            'period' => 'custom',
            'date_from' => "{$year}-11-01",
            'date_to' => "{$year}-11-30",
        ]));
        $reportMonthlyNov->assertStatus(200);
        $reportMonthlyNov->assertSee('ORD-1869');
        $reportMonthlyNov->assertSee('Bu Rina');
    }

    public function test_excel_pivot_export_generates_valid_xlsx_and_roundtrips_with_importer(): void
    {
        $admin = $this->createAdmin('owner');

        $orderOne = Order::create([
            'order_number' => 'ORD-XLS-01',
            'customer_name' => 'Pelanggan Pivot A',
            'customer_phone' => '081211112222',
            'service_area' => 'Dusun 1',
            'product_type' => 'isi_ulang',
            'qty_isi_ulang' => 3,
            'qty_galon_baru' => 0,
            'quantity' => 3,
            'unit_price' => 7000,
            'shipping_cost' => 0,
            'total' => 21000,
            'delivery_method' => 'diantar',
            'payment_method' => 'tunai',
            'status' => 'selesai',
            'payment_status' => 'lunas',
            'paid_amount' => 21000,
            'paid_at' => '2026-02-10 10:00:00',
            'is_manual' => true,
            'order_source' => 'langsung',
        ]);
        $orderOne->forceFill(['created_at' => '2026-02-10 10:00:00', 'updated_at' => '2026-02-10 10:00:00'])->saveQuietly();

        $orderTwo = Order::create([
            'order_number' => 'ORD-XLS-02',
            'customer_name' => 'Pelanggan Pivot B',
            'customer_phone' => '081233334444',
            'service_area' => 'Dusun 2',
            'product_type' => 'galon_baru',
            'qty_isi_ulang' => 0,
            'qty_galon_baru' => 1,
            'quantity' => 1,
            'unit_price' => 45000,
            'shipping_cost' => 2000,
            'total' => 47000,
            'delivery_method' => 'diantar',
            'payment_method' => 'cod',
            'status' => 'baru',
            'payment_status' => 'belum_bayar',
            'paid_amount' => 0,
            'is_manual' => false,
            'order_source' => 'website',
        ]);
        $orderTwo->forceFill(['created_at' => '2026-02-15 11:00:00', 'updated_at' => '2026-02-15 11:00:00'])->saveQuietly();

        Expense::create([
            'expense_date' => '2026-02-12',
            'category' => 'bensin',
            'description' => 'BBM Pengiriman Februari',
            'amount' => 15000,
            'created_by' => 'Admin Test',
        ]);

        $dashResponse = $this->actingAs($admin)->get(route('admin.dashboard', ['tahun' => 2026]));
        $dashResponse->assertStatus(200);
        $dashResponse->assertSee('format=xlsx', false);

        $ieResponse = $this->actingAs($admin)->get(route('admin.import-export.index', ['year' => 2026]));
        $ieResponse->assertStatus(200);
        $ieResponse->assertSee('Excel (.xlsx');

        $reportPage = $this->actingAs($admin)->get(route('admin.reports.index', ['tahun' => 2026]));
        $reportPage->assertStatus(200);
        $reportPage->assertSee('format=xlsx', false);

        $exportResponse = $this->actingAs($admin)->get(route('admin.reports.export', [
            'export_type' => 'cashflow',
            'format' => 'xlsx',
            'date_from' => '2026-01-01',
            'date_to' => '2026-12-31',
        ]));

        $exportResponse->assertStatus(200);
        $this->assertStringContainsString(
            'openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $exportResponse->headers->get('content-type')
        );
        $this->assertStringContainsString(
            'laporan-arus-kas-pivot-toya-2026-01-01-sd-2026-12-31.xlsx',
            (string) $exportResponse->headers->get('content-disposition')
        );

        $xlsxBytes = $exportResponse->streamedContent();
        $tmpFile = tempnam(sys_get_temp_dir(), 'toya_xlsx_');
        $this->assertNotFalse($tmpFile);
        $xlsxPath = $tmpFile.'.xlsx';
        @unlink($tmpFile);
        file_put_contents($xlsxPath, $xlsxBytes);

        try {
            $zip = new \ZipArchive;
            $this->assertTrue($zip->open($xlsxPath) === true);

            foreach ([
                'xl/workbook.xml',
                'xl/styles.xml',
                'xl/sharedStrings.xml',
                'xl/worksheets/sheet1.xml',
                'xl/worksheets/sheet2.xml',
                'xl/worksheets/sheet3.xml',
            ] as $entry) {
                $xml = $zip->getFromName($entry);
                $this->assertNotFalse($xml, "Missing {$entry} inside XLSX archive");
                $this->assertNotFalse(@simplexml_load_string((string) $xml), "Invalid XML in {$entry}");
            }

            $workbookXml = (string) $zip->getFromName('xl/workbook.xml');
            $this->assertStringContainsString('Data Transaksi', $workbookXml);
            $this->assertStringContainsString('Pivot Rekap Bulanan', $workbookXml);
            $this->assertStringContainsString('Pivot Produk &amp; Bayar', $workbookXml);

            $sheet2Xml = (string) $zip->getFromName('xl/worksheets/sheet2.xml');
            $sheet2Decoded = html_entity_decode($sheet2Xml, ENT_QUOTES | ENT_XML1, 'UTF-8');
            $this->assertStringContainsString("COUNTIFS('Data Transaksi'!", $sheet2Decoded);
            $this->assertStringContainsString("SUMIFS('Data Transaksi'!", $sheet2Decoded);
            $this->assertStringContainsString('<v>21000</v>', $sheet2Xml);
            $this->assertStringContainsString('<v>47000</v>', $sheet2Xml);
            $this->assertStringContainsString('<v>15000</v>', $sheet2Xml);
            $this->assertStringContainsString('<v>53000</v>', $sheet2Xml);

            $sheet3Xml = (string) $zip->getFromName('xl/worksheets/sheet3.xml');
            $sheet3Decoded = html_entity_decode($sheet3Xml, ENT_QUOTES | ENT_XML1, 'UTF-8');
            $this->assertStringContainsString("SUMIFS('Data Transaksi'!", $sheet3Decoded);
            $zip->close();

            $parsed = SpreadsheetReportImporter::parseFile($xlsxPath, 'laporan-arus-kas-pivot.xlsx');
            $this->assertEmpty($parsed['warnings'] ?? [], implode('; ', $parsed['warnings'] ?? []));
            $this->assertCount(3, $parsed['rows']);

            $orderNums = array_column($parsed['rows'], 'order_number');
            $this->assertContains('ORD-XLS-01', $orderNums);
            $this->assertContains('ORD-XLS-02', $orderNums);

            $expenseRows = array_values(array_filter(
                $parsed['rows'],
                fn (array $r): bool => ($r['kind'] ?? '') === 'expense'
            ));
            $this->assertCount(1, $expenseRows);
            $this->assertSame(15000, $expenseRows[0]['amount']);
        } finally {
            @unlink($xlsxPath);
        }

        $customerExport = $this->actingAs($admin)->get(route('admin.customers.export', ['format' => 'xlsx']));
        $customerExport->assertStatus(200);
        $this->assertStringContainsString('.xlsx', (string) $customerExport->headers->get('content-disposition'));

        $custBytes = $customerExport->streamedContent();
        $tmpCust = tempnam(sys_get_temp_dir(), 'toya_cust_');
        $this->assertNotFalse($tmpCust);
        $custPath = $tmpCust.'.xlsx';
        @unlink($tmpCust);
        file_put_contents($custPath, $custBytes);

        try {
            $zip = new \ZipArchive;
            $this->assertTrue($zip->open($custPath) === true);
            $wbXml = (string) $zip->getFromName('xl/workbook.xml');
            $this->assertStringContainsString('Data Pelanggan', $wbXml);
            $this->assertStringContainsString('Pivot Area &amp; Segmen', $wbXml);

            $custSheet2 = (string) $zip->getFromName('xl/worksheets/sheet2.xml');
            $custSheet2Decoded = html_entity_decode($custSheet2, ENT_QUOTES | ENT_XML1, 'UTF-8');
            $this->assertStringContainsString("COUNTIF('Data Pelanggan'!", $custSheet2Decoded);
            $zip->close();
        } finally {
            @unlink($custPath);
        }
    }

    public function test_export_supports_all_data_and_specific_month_and_expense_input_from_finance_page(): void
    {
        $admin = $this->createAdmin('owner');

        // Test Input Pengeluaran dari halaman Laporan / Keuangan
        $expenseResponse = $this->actingAs($admin)->post(route('admin.finance.expenses.store'), [
            'expense_date' => '2026-05-15',
            'category' => 'lainnya',
            'amount' => 35000,
            'description' => 'Beli pembersih galon dari halaman laporan',
        ]);
        $expenseResponse->assertRedirect();
        $this->assertDatabaseHas('expenses', [
            'category' => 'lainnya',
            'amount' => 35000,
            'description' => 'Beli pembersih galon dari halaman laporan',
        ]);

        // Test Ekspor Semua Data (laporan-arus-kas-pivot-toya-semua-data.xlsx)
        $exportAll = $this->actingAs($admin)->get(route('admin.reports.export', [
            'export_type' => 'cashflow',
            'format' => 'xlsx',
            'scope' => 'all',
        ]));
        $exportAll->assertStatus(200);
        $this->assertStringContainsString(
            'laporan-arus-kas-pivot-toya-semua-data.xlsx',
            (string) $exportAll->headers->get('content-disposition')
        );

        // Test Ekspor Per Bulan tertentu
        $exportMonth = $this->actingAs($admin)->get(route('admin.reports.export', [
            'export_type' => 'cashflow',
            'format' => 'xlsx',
            'period' => 'month',
            'month' => 5,
            'tahun' => 2026,
        ]));
        $exportMonth->assertStatus(200);
        $this->assertStringContainsString(
            '2026-05-01-sd-2026-05-31',
            (string) $exportMonth->headers->get('content-disposition')
        );

        // Halaman laporan memuat modal input pengeluaran dan opsi ekspor
        $reportPage = $this->actingAs($admin)->get(route('admin.finance.index'));
        $reportPage->assertStatus(200);
        $reportPage->assertSee('+ Input Pengeluaran');
        $reportPage->assertSee('Semua Data (Keseluruhan Riwayat Transaksi)');
    }

    public function test_dashboard_reset_data_removes_uploaded_data_or_all_transactions_safely(): void
    {
        $owner = $this->createAdmin('owner');
        $year = now()->year;

        // Data pesanan manual (bukan hasil upload) harus tetap utuh saat reset scope=imported
        $manualOrder = Order::create([
            'order_number' => 'TY-MANUAL-001',
            'customer_name' => 'Pelanggan Manual',
            'customer_phone' => '628111111111',
            'address' => 'Jl. Melati No. 1',
            'product_type' => 'isi_ulang',
            'qty_isi_ulang' => 2,
            'qty_galon_baru' => 0,
            'quantity' => 2,
            'unit_price' => 8000,
            'shipping_cost' => 0,
            'total' => 16000,
            'delivery_method' => 'diantar',
            'delivery_date' => "{$year}-11-05",
            'payment_method' => 'tunai',
            'status' => 'selesai',
            'payment_status' => 'lunas',
            'paid_amount' => 16000,
            'paid_at' => "{$year}-11-05 10:00:00",
            'is_manual' => true,
            'is_imported' => false,
            'order_source' => 'langsung',
        ]);

        Customer::create([
            'name' => 'Pelanggan Manual',
            'phone' => '628111111111',
            'total_orders' => 1,
            'total_spent' => 16000,
        ]);

        // Impor file CSV (pemasukan + pengeluaran) via endpoint dashboard.import
        $cashflowCsv = implode("\n", [
            'Tanggal,Jenis,Keterangan / Pelanggan,Jumlah Galon,Nominal (Rp),Metode / Kategori',
            "{$year}-10-20,Pemasukan,Pelanggan Upload CSV,4,32000,Tunai",
            "{$year}-10-20,Pengeluaran,Beli BBM Kurir,0,-50000,Operasional",
        ]);

        $this->actingAs($owner)->post(route('admin.dashboard.import'), [
            'spreadsheet_file' => UploadedFile::fake()->createWithContent('uji-reset.csv', $cashflowCsv),
        ])->assertRedirect();

        $this->assertSame(2, Order::count());
        $this->assertSame(1, Expense::count());
        $this->assertTrue(ActivityLog::where('action', 'Impor Spreadsheet Penjualan')->exists());

        // 1. Reset scope=imported hanya menghapus data hasil upload/impor & riwayat impor
        $resetImported = $this->actingAs($owner)->post(route('admin.dashboard.reset-data'), [
            'scope' => 'imported',
        ]);
        $resetImported->assertRedirect(route('admin.import-export.index'));
        $resetImported->assertSessionHas('success');

        $this->assertDatabaseHas('orders', ['id' => $manualOrder->id, 'order_number' => 'TY-MANUAL-001']);
        $this->assertSame(1, Order::count());
        $this->assertSame(0, Expense::count());
        $this->assertDatabaseHas('customers', ['phone' => '628111111111']);
        $this->assertFalse(ActivityLog::where('action', 'Impor Spreadsheet Penjualan')->exists());

        // 2. Reset scope=all mengosongkan seluruh transaksi & pelanggan namun menjaga akun admin & produk
        $resetAll = $this->actingAs($owner)->post(route('admin.dashboard.reset-data'), [
            'scope' => 'all',
        ]);
        $resetAll->assertRedirect(route('admin.import-export.index'));
        $resetAll->assertSessionHas('success');

        $this->assertSame(0, Order::count());
        $this->assertSame(0, Expense::count());
        $this->assertSame(0, Customer::count());
        $this->assertGreaterThan(0, Product::count());
        $this->assertDatabaseHas('users', ['id' => $owner->id]);
    }

    public function test_month_and_year_filters_work_on_dashboard_reports_and_orders(): void
    {
        $owner = $this->createAdmin('owner');

        $ordMar25 = Order::create([
            'order_number' => 'ORD-MAR-25',
            'customer_name' => 'Pelanggan Maret 2025',
            'customer_phone' => '628120000001',
            'address' => 'Jl. A',
            'product_type' => 'isi_ulang',
            'qty_isi_ulang' => 3,
            'qty_galon_baru' => 0,
            'quantity' => 3,
            'unit_price' => 8000,
            'shipping_cost' => 0,
            'total' => 24000,
            'delivery_method' => 'diantar',
            'payment_method' => 'tunai',
            'status' => 'selesai',
            'payment_status' => 'lunas',
            'paid_amount' => 24000,
            'paid_at' => '2025-03-10 10:00:00',
            'is_manual' => true,
            'order_source' => 'langsung',
        ]);
        $ordMar25->forceFill(['created_at' => '2025-03-10 10:00:00', 'updated_at' => '2025-03-10 10:00:00'])->saveQuietly();

        $ordOct26 = Order::create([
            'order_number' => 'ORD-OCT-26',
            'customer_name' => 'Pelanggan Oktober 2026',
            'customer_phone' => '628120000002',
            'address' => 'Jl. B',
            'product_type' => 'isi_ulang',
            'qty_isi_ulang' => 5,
            'qty_galon_baru' => 0,
            'quantity' => 5,
            'unit_price' => 8000,
            'shipping_cost' => 0,
            'total' => 40000,
            'delivery_method' => 'diantar',
            'payment_method' => 'tunai',
            'status' => 'selesai',
            'payment_status' => 'lunas',
            'paid_amount' => 40000,
            'paid_at' => '2026-10-12 10:00:00',
            'is_manual' => true,
            'order_source' => 'langsung',
        ]);
        $ordOct26->forceFill(['created_at' => '2026-10-12 10:00:00', 'updated_at' => '2026-10-12 10:00:00'])->saveQuietly();

        $ordNov26 = Order::create([
            'order_number' => 'ORD-NOV-26',
            'customer_name' => 'Pelanggan November 2026',
            'customer_phone' => '628120000003',
            'address' => 'Jl. C',
            'product_type' => 'isi_ulang',
            'qty_isi_ulang' => 4,
            'qty_galon_baru' => 0,
            'quantity' => 4,
            'unit_price' => 8000,
            'shipping_cost' => 0,
            'total' => 32000,
            'delivery_method' => 'diantar',
            'payment_method' => 'cod',
            'status' => 'diproses',
            'payment_status' => 'belum_bayar',
            'paid_amount' => 0,
            'is_manual' => true,
            'order_source' => 'whatsapp',
        ]);
        $ordNov26->forceFill(['created_at' => '2026-11-05 10:00:00', 'updated_at' => '2026-11-05 10:00:00'])->saveQuietly();

        Expense::create([
            'category' => 'bensin',
            'amount' => 15000,
            'expense_date' => '2026-10-12',
            'description' => 'BBM Oktober',
            'created_by' => $owner->name,
        ]);

        // 1. Dashboard: filter bulan + tahun
        $dashOct26 = $this->actingAs($owner)->get(route('admin.dashboard', ['month' => 10, 'year' => 2026]));
        $dashOct26->assertOk();
        $dashOct26->assertSee('name="month"', false);
        $dashOct26->assertSee('name="year"', false);
        $dashOct26->assertSee('Ringkasan Oktober 2026');
        $dashOct26->assertSee('Rp 40.000');
        $dashOct26->assertSee('Rp 15.000');
        $dashOct26->assertSee('ORD-OCT-26');
        $dashOct26->assertDontSee('ORD-NOV-26');

        $dash2025 = $this->actingAs($owner)->get(route('admin.dashboard', ['year' => 2025]));
        $dash2025->assertOk();
        $dash2025->assertSee('Ringkasan tahun 2025');
        $dash2025->assertSee('Rp 24.000');
        $dash2025->assertSee('ORD-MAR-25');

        // 2. Laporan: filter bulan + tahun
        $reportOct26 = $this->actingAs($owner)->get(route('admin.reports.index', ['month' => 10, 'year' => 2026]));
        $reportOct26->assertOk();
        $reportOct26->assertSee('name="month"', false);
        $reportOct26->assertSee('name="year"', false);
        $reportOct26->assertSee('Total Nilai Penjualan');
        $reportOct26->assertSee('Rp 40.000');
        $reportOct26->assertSee('ORD-OCT-26');
        $reportOct26->assertDontSee('ORD-NOV-26');

        $report2025 = $this->actingAs($owner)->get(route('admin.reports.index', ['year' => 2025]));
        $report2025->assertOk();
        $report2025->assertSee('Ringkasan tahun 2025');
        $report2025->assertSee('Rp 24.000');

        // 3. Pesanan: filter bulan + tahun
        $ordersOct26 = $this->actingAs($owner)->get(route('admin.orders.index', ['month' => 10, 'year' => 2026]));
        $ordersOct26->assertOk();
        $ordersOct26->assertSee('name="month"', false);
        $ordersOct26->assertSee('name="year"', false);
        $ordersOct26->assertSee('Semua (1)');
        $ordersOct26->assertSee('ORD-OCT-26');
        $ordersOct26->assertDontSee('ORD-NOV-26');
        $ordersOct26->assertDontSee('ORD-MAR-25');
    }

    public function test_quick_new_order_panel_assigns_unique_customer_id_and_supports_repeat_orders(): void
    {
        $owner = $this->createAdmin('owner');

        // 1. Halaman Pesanan menampilkan tombol Tambah pesanan & panel Pesanan baru + ID Pelanggan & Jenis kelamin
        $page = $this->actingAs($owner)->get(route('admin.orders.index'));
        $page->assertOk();
        $page->assertSee('Pesanan baru');
        $page->assertSee('Pelanggan lama');
        $page->assertSee('Pelanggan baru');
        $page->assertSee('Jenis kelamin');
        $page->assertSee('Laki-laki');
        $page->assertSee('Perempuan');
        $page->assertSee('Tanggal beli');
        $page->assertSee('Jumlah galon');
        $page->assertSee('Harga per galon');
        $page->assertSee('Harga lainnya (4)');
        $page->assertSee('qckToggleMorePricesBtn', false);
        $page->assertSee('qckExtraPricesDrawer', false);
        $page->assertSee('Rp 5.000');
        $page->assertSee('Rp 8.000');
        $page->assertSee('Antar atau ambil');
        $page->assertSee('Pengantar');
        $page->assertSee('Cara bayar');
        $page->assertSeeText('Total: pilih harga dulu');

        // 2. Simpan pesanan pertama (Pelanggan baru tanpa nomor HP -> mendapat ID unik pertama + jenis kelamin Perempuan)
        $res1 = $this->actingAs($owner)->post(route('admin.orders.store'), [
            'is_quick_order' => 1,
            'customer_mode' => 'new',
            'customer_gender' => 'perempuan',
            'customer_name' => 'Bu Rina',
            'customer_phone' => '',
            'order_date' => '2026-11-12',
            'qty_galon' => 2,
            'unit_price' => 8000,
            'delivery_method' => 'diantar',
            'courier_name' => 'Dedi',
            'payment_method' => 'piutang',
        ]);
        $res1->assertRedirect(route('admin.orders.index'));
        $res1->assertSessionHas('success');

        // 3. Simpan pesanan kedua dengan ID Pelanggan khusus + jenis kelamin Laki-laki -> mendapat ID unik berbeda
        $res2 = $this->actingAs($owner)->post(route('admin.orders.store'), [
            'is_quick_order' => 1,
            'customer_mode' => 'new',
            'customer_code' => 'PLG-KHUSUS-02',
            'customer_gender' => 'laki_laki',
            'customer_name' => 'Pak Budi',
            'customer_phone' => '',
            'order_date' => '2026-11-11',
            'qty_galon' => 1,
            'unit_price' => 7000,
            'delivery_method' => 'ambil_sendiri',
            'courier_name' => 'Belum ditentukan',
            'payment_method' => 'tunai',
        ]);
        $res2->assertRedirect(route('admin.orders.index'));

        $customers = Customer::orderBy('id')->get();
        $this->assertCount(2, $customers);
        $cust1 = $customers[0];
        $cust2 = $customers[1];

        $this->assertNotEmpty($cust1->customer_code);
        $this->assertNotEmpty($cust2->customer_code);
        $this->assertNotSame($cust1->customer_code, $cust2->customer_code);
        $this->assertSame('CU-10066', $cust1->customer_code);
        $this->assertSame('PLG-KHUSUS-02', $cust2->customer_code);
        $this->assertSame('perempuan', $cust1->gender);
        $this->assertSame('laki_laki', $cust2->gender);

        $order1 = Order::where('customer_id', $cust1->id)->first();
        $order2 = Order::where('customer_id', $cust2->id)->first();

        $this->assertNotNull($order1);
        $this->assertNotNull($order2);
        $this->assertSame(16000, (int) $order1->total);
        $this->assertSame('Dedi', $order1->courier_name);
        $this->assertSame('piutang', $order1->payment_method);
        $this->assertSame('belum_dibayar', $order1->payment_status);

        $this->assertSame(7000, (int) $order2->total);
        $this->assertSame('selesai', $order2->status);
        $this->assertSame('lunas', $order2->payment_status);
        $this->assertSame('2026-11-11', $order2->created_at->toDateString());

        // 4. Repeat order memakai Pelanggan lama -> memakai customer_id dan customer_code yang sama
        $res3 = $this->actingAs($owner)->post(route('admin.orders.store'), [
            'is_quick_order' => 1,
            'customer_mode' => 'existing',
            'selected_customer_id' => $cust1->id,
            'order_date' => '2026-11-12',
            'qty_galon' => 3,
            'unit_price' => 6000,
            'delivery_method' => 'diantar',
            'courier_name' => 'Asep',
            'payment_method' => 'qris',
        ]);
        $res3->assertRedirect(route('admin.orders.index'));

        $this->assertCount(2, Customer::all());
        $cust1->refresh();
        $this->assertSame(2, (int) $cust1->total_orders);
        $this->assertSame(34000, (int) $cust1->total_spent);

        // 5. Nomor ID pelanggan & jenis kelamin terlihat di halaman Pesanan, Detail Pesanan, & Pelanggan
        $ordersPage = $this->actingAs($owner)->get(route('admin.orders.index'));
        $ordersPage->assertOk();
        $ordersPage->assertSee($cust1->customer_code);
        $ordersPage->assertSee($cust2->customer_code);
        $ordersPage->assertSee('Perempuan');
        $ordersPage->assertSee('Laki-laki');
        $ordersPage->assertSee('BERUTANG Rp 16.000');
        $ordersPage->assertSee('ord-btn-detail', false);
        $ordersPage->assertSee(route('admin.orders.show', $order1), false);

        $detailPage = $this->actingAs($owner)->get(route('admin.orders.show', $order2));
        $detailPage->assertOk();
        $detailPage->assertSee('ID Pelanggan');
        $detailPage->assertSee('PLG-KHUSUS-02');
        $detailPage->assertSee('Jenis Kelamin');
        $detailPage->assertSee('Laki-laki');

        // 6. Edit pesanan juga dapat memperbarui ID Pelanggan & Jenis Kelamin
        $this->actingAs($owner)->put(route('admin.orders.update', $order2), [
            'customer_code' => 'PLG-EDIT-99',
            'customer_gender' => 'perempuan',
            'customer_name' => 'Pak Budi Edit',
            'customer_phone' => $order2->customer_phone,
            'qty_isi_ulang' => 1,
            'qty_galon_baru' => 0,
            'delivery_method' => 'ambil_sendiri',
        ])->assertRedirect();

        $cust2->refresh();
        $this->assertSame('PLG-EDIT-99', $cust2->customer_code);
        $this->assertSame('perempuan', $cust2->gender);

        $customersPage = $this->actingAs($owner)->get(route('admin.customers.index', ['q' => 'PLG-EDIT-99']));
        $customersPage->assertOk();
        $customersPage->assertSee('PLG-EDIT-99');
        $customersPage->assertSee('Perempuan');
        $customersPage->assertDontSee($cust1->customer_code);
    }

    public function test_customers_debt_filter_and_customer_history_panel(): void
    {
        $owner = $this->createAdmin('owner');

        $custUtang = Customer::create([
            'customer_code' => 'PLG-0101',
            'name' => 'Bu Sari Utang',
            'phone' => '628120000101',
            'service_area' => 'Dusun 1',
            'total_orders' => 2,
            'total_spent' => 30000,
        ]);

        $custLunas = Customer::create([
            'customer_code' => 'PLG-0102',
            'name' => 'Pak Joko Lunas',
            'phone' => '628120000102',
            'service_area' => 'Dusun 2',
            'total_orders' => 1,
            'total_spent' => 16000,
        ]);

        Order::create([
            'order_number' => 'TY-CUST-001',
            'customer_id' => $custUtang->id,
            'customer_name' => $custUtang->name,
            'customer_phone' => $custUtang->phone,
            'address' => 'Dusun 1',
            'product_type' => 'isi_ulang',
            'qty_isi_ulang' => 2,
            'qty_galon_baru' => 0,
            'quantity' => 2,
            'unit_price' => 8000,
            'shipping_cost' => 0,
            'total' => 16000,
            'delivery_method' => 'diantar',
            'payment_method' => 'piutang',
            'status' => 'selesai',
            'payment_status' => 'belum_dibayar',
            'paid_amount' => 0,
            'is_manual' => true,
            'order_source' => 'whatsapp',
        ]);

        $oldOrder = Order::create([
            'order_number' => 'TY-CUST-002',
            'customer_id' => $custUtang->id,
            'customer_name' => $custUtang->name,
            'customer_phone' => $custUtang->phone,
            'address' => 'Dusun 1',
            'product_type' => 'isi_ulang',
            'qty_isi_ulang' => 2,
            'qty_galon_baru' => 0,
            'quantity' => 2,
            'unit_price' => 7000,
            'shipping_cost' => 0,
            'total' => 14000,
            'delivery_method' => 'ambil_sendiri',
            'payment_method' => 'tunai',
            'status' => 'selesai',
            'payment_status' => 'lunas',
            'paid_amount' => 14000,
            'is_manual' => true,
            'order_source' => 'langsung',
        ]);
        $lastMonth = now()->subMonthNoOverflow();
        $oldOrder->forceFill(['created_at' => $lastMonth, 'updated_at' => $lastMonth])->saveQuietly();

        Order::create([
            'order_number' => 'TY-CUST-003',
            'customer_id' => $custLunas->id,
            'customer_name' => $custLunas->name,
            'customer_phone' => $custLunas->phone,
            'address' => 'Dusun 2',
            'product_type' => 'isi_ulang',
            'qty_isi_ulang' => 2,
            'qty_galon_baru' => 0,
            'quantity' => 2,
            'unit_price' => 8000,
            'shipping_cost' => 0,
            'total' => 16000,
            'delivery_method' => 'diantar',
            'payment_method' => 'qris',
            'status' => 'selesai',
            'payment_status' => 'lunas',
            'paid_amount' => 16000,
            'is_manual' => true,
            'order_source' => 'whatsapp',
        ]);

        // 1. Halaman Pelanggan menampilkan Total piutang, tab Masih berutang, kolom Utang & tombol Riwayat
        $allPage = $this->actingAs($owner)->get(route('admin.customers.index'));
        $allPage->assertOk();
        $allPage->assertSee('Total piutang');
        $allPage->assertSee('Rp 16.000');
        $allPage->assertSee('Piutang (1)');
        $allPage->assertSee('Piutang');
        $allPage->assertSee('Riwayat');
        $allPage->assertSee('Bu Sari Utang');
        $allPage->assertSee('Pak Joko Lunas');

        // 2. Filter "Masih berutang" hanya menampilkan pelanggan yang berutang
        $debtPage = $this->actingAs($owner)->get(route('admin.customers.index', ['segment' => 'berutang']));
        $debtPage->assertOk();
        $debtPage->assertSee('Bu Sari Utang');
        $debtPage->assertDontSee('Pak Joko Lunas');

        // 3. Panel Riwayat pelanggan (Bulan ini vs Semua waktu)
        $historyThisMonth = $this->actingAs($owner)->get(route('admin.customers.index', [
            'history_customer' => $custUtang->id,
            'history_period' => 'bulan_ini',
        ]));
        $historyThisMonth->assertOk();
        $historyThisMonth->assertSee('Riwayat Bu Sari Utang (PLG-0101)');
        $historyThisMonth->assertSee('Bulan ini');
        $historyThisMonth->assertSee('Bulan lalu');
        $historyThisMonth->assertSee('Semua waktu');
        $historyThisMonth->assertSee('Atur tanggal');
        $historyThisMonth->assertSee('2 galon');
        $historyThisMonth->assertSee('1 kali');

        $historyAllTime = $this->actingAs($owner)->get(route('admin.customers.index', [
            'history_customer' => $custUtang->id,
            'history_period' => 'semua',
        ]));
        $historyAllTime->assertOk();
        $historyAllTime->assertSee('4 galon');
        $historyAllTime->assertSee('2 kali');
        $historyAllTime->assertSee('Rp 30.000');
        $historyAllTime->assertSee('Rp 16.000');
    }

    public function test_inventory_items_are_shown_and_editable_in_products_stock_page(): void
    {
        $owner = $this->createAdmin('owner');
        $manager = $this->createAdmin('manager');

        // 1. Delapan item default tampil lengkap beserta keuntungan
        $page = $this->actingAs($owner)->get(route('admin.products-stock.index'));
        $page->assertOk();
        $page->assertSee('Data barang');
        $page->assertSee('+ Tambah barang');
        $page->assertSee('TY-101');
        $page->assertSee('Air Isi Ulang Toya+ 7k');
        $page->assertSee('TY-201');
        $page->assertSee('Galon Toya+ Kran');
        $page->assertSee('TY-105');
        $page->assertSee('Air Isi Ulang Toya+ 10k');
        $page->assertSee('Rp 5.000');
        $page->assertSee('Rp 8.000');

        // 2. Ubah item yang ada -> harga beli/jual/kode/nama diperbarui & keuntungan dihitung ulang
        $targetItem = InventoryItem::where('code', 'TY-101')->firstOrFail();

        $updateResponse = $this->actingAs($owner)
            ->put(route('admin.products-stock.items.update', $targetItem), [
                'code' => 'TY-101A',
                'name' => 'Air Isi Ulang Toya+ 7k Spesial',
                'unit' => 'Galon',
                'purchase_price' => 2500,
                'selling_price' => 9000,
            ]);

        $updateResponse->assertRedirect(route('admin.products-stock.index'));
        $this->assertDatabaseHas('inventory_items', [
            'id' => $targetItem->id,
            'code' => 'TY-101A',
            'name' => 'Air Isi Ulang Toya+ 7k Spesial',
            'unit' => 'Galon',
            'purchase_price' => 2500,
            'selling_price' => 9000,
        ]);

        $afterUpdate = $this->actingAs($owner)->get(route('admin.products-stock.index'));
        $afterUpdate->assertOk();
        $afterUpdate->assertSee('TY-101A');
        $afterUpdate->assertSee('Air Isi Ulang Toya+ 7k Spesial');
        $afterUpdate->assertSee('Rp 6.500');

        // 3. Tambah item baru dan hapus item tersebut
        $storeResponse = $this->actingAs($owner)
            ->post(route('admin.products-stock.items.store'), [
                'code' => 'ty-301',
                'name' => 'Dispenser Toya+',
                'unit' => 'Unit',
                'purchase_price' => 100000,
                'selling_price' => 135000,
            ]);

        $storeResponse->assertRedirect(route('admin.products-stock.index'));
        $this->assertDatabaseHas('inventory_items', [
            'code' => 'TY-301',
            'name' => 'Dispenser Toya+',
            'unit' => 'Unit',
            'purchase_price' => 100000,
            'selling_price' => 135000,
        ]);

        $newItem = InventoryItem::where('code', 'TY-301')->firstOrFail();

        $deleteResponse = $this->actingAs($owner)
            ->delete(route('admin.products-stock.items.destroy', $newItem));

        $deleteResponse->assertRedirect(route('admin.products-stock.index'));
        $this->assertDatabaseMissing('inventory_items', ['id' => $newItem->id]);

        // 4. Manager hanya read-only (tidak melihat tombol tambah/ubah/hapus & rute mutasi ditolak)
        $managerPage = $this->actingAs($manager)->get(route('admin.products-stock.index'));
        $managerPage->assertOk();
        $managerPage->assertSee('Data barang');
        $managerPage->assertSee('TY-101A');
        $managerPage->assertDontSee('+ Tambah barang');
        $managerPage->assertDontSee('>Ubah<', false);

        $this->actingAs($manager)
            ->post(route('admin.products-stock.items.store'), [
                'code' => 'TY-999',
                'name' => 'Barang Ditolak',
                'unit' => 'Pcs',
                'purchase_price' => 1000,
                'selling_price' => 2000,
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('inventory_items', ['code' => 'TY-999']);
    }

    public function test_streamlined_report_tabs_gap_detection_products_and_customers(): void
    {
        $owner = $this->createAdmin('owner');
        $year = 2025;

        // Customer rutin (3x di Mei 2025 -> otomatis masuk daftar follow-up > 30 hari & picu gap Juni-Juli)
        $loyalCustomer = Customer::create([
            'customer_code' => 'PLG-0501',
            'name' => 'Pondok Bandengan',
            'phone' => '6281111222333',
            'total_orders' => 3,
            'total_spent' => 42000,
        ]);

        foreach ([4, 11, 18] as $day) {
            $dt = Carbon::create($year, 5, $day, 10, 0, 0);
            Order::forceCreate([
                'order_number' => 'TY-GAP-05'.$day,
                'customer_id' => $loyalCustomer->id,
                'customer_name' => 'Pondok Bandengan',
                'customer_phone' => '6281111222333',
                'service_area' => 'Bandengan',
                'address' => 'Jl. Bandengan No. 1',
                'product_type' => 'isi_ulang',
                'qty_isi_ulang' => 2,
                'qty_galon_baru' => 0,
                'quantity' => 2,
                'unit_price' => 7000,
                'shipping_cost' => 0,
                'total' => 14000,
                'delivery_method' => 'diantar',
                'delivery_date' => $dt->toDateString(),
                'payment_method' => 'cod',
                'status' => 'selesai',
                'payment_status' => 'lunas',
                'created_at' => $dt,
                'updated_at' => $dt,
            ]);
        }

        // Order di Agustus 2025 (Juni & Juli sengaja kosong -> harus muncul catatan bulan kosong)
        $augDt = Carbon::create($year, 8, 4, 14, 0, 0);
        Order::forceCreate([
            'order_number' => 'TY-GAP-0804',
            'customer_name' => 'Esteje Laban',
            'customer_phone' => '6281999888777',
            'service_area' => 'Laban',
            'address' => 'Laban Raya',
            'product_type' => 'galon_baru',
            'qty_isi_ulang' => 0,
            'qty_galon_baru' => 1,
            'quantity' => 1,
            'unit_price' => 50000,
            'shipping_cost' => 0,
            'total' => 50000,
            'delivery_method' => 'diantar',
            'delivery_date' => $augDt->toDateString(),
            'payment_method' => 'transfer',
            'status' => 'selesai',
            'payment_status' => 'lunas',
            'created_at' => $augDt,
            'updated_at' => $augDt,
        ]);

        // 1. Tab Ringkasan Tahun: KPI Tahunan + deteksi Juni, Juli kosong + Hari paling ramai
        $yearly = $this->actingAs($owner)->get(route('admin.reports.index', ['year' => $year]));
        $yearly->assertOk();
        $yearly->assertSee('Total pemasukan');
        $yearly->assertSee('Total pengeluaran');
        $yearly->assertSee('Laba bersih');
        $yearly->assertSee('Galon terjual');
        $yearly->assertSee('Pemasukan dan pengeluaran per bulan');
        $yearly->assertSee('Komposisi pengeluaran');
        $yearly->assertDontSee('Pemasukan per produk');
        $yearly->assertSee('Jumlah transaksi');
        $yearly->assertSee('Customer aktif');
        $yearly->assertSee('Rata-rata per transaksi');
        $yearly->assertSee('Hari paling ramai (Senin');
        $yearly->assertSee('Catatan data kosong:');
        $yearly->assertSee('Juni, Juli');

        // 2. Tab Laporan Bulanan: ada Tren omzet harian
        $monthly = $this->actingAs($owner)->get(route('admin.reports.index', [
            'tab' => 'monthly',
            'year' => $year,
            'month' => 5,
        ]));
        $monthly->assertOk();
        $monthly->assertSee('Tren omzet harian');

        // 3. Tab Produk & Profitabilitas: Modal vs Profit + mapping ke TY-101 & TY-202
        $productsTab = $this->actingAs($owner)->get(route('admin.reports.index', [
            'tab' => 'products',
            'year' => $year,
        ]));
        $productsTab->assertOk();
        $productsTab->assertSee('Modal vs profit per bulan ('.$year.')');
        $productsTab->assertSee('Evaluasi margin');
        $productsTab->assertSee('TY-101');
        $productsTab->assertSee('TY-202');
        $productsTab->assertSee('Total modal (HPP)');
        $productsTab->assertSee('Laba kotor barang');

        // 4. Tab Analisis Pelanggan: Top 10 + konsentrasi + Baru vs Lama + Follow-up >30 hari
        $customersTab = $this->actingAs($owner)->get(route('admin.reports.index', [
            'tab' => 'customers',
            'year' => $year,
        ]));
        $customersTab->assertOk();
        $customersTab->assertSee('Top 10 customer');
        $customersTab->assertSee('Ringkasan konsentrasi:');
        $customersTab->assertSee('Esteje Laban');
        $customersTab->assertSee('Pondok Bandengan');
        $customersTab->assertSee('PLG-0501');
        $customersTab->assertSee('Pelanggan baru vs pelanggan lama per bulan');
        $customersTab->assertSee('Customer rutin yang lama tidak order (Perlu follow-up)');
        $customersTab->assertSee('Chat WA');
    }

    public function test_spreadsheet_import_syncs_cu_customer_codes_names_and_inventory_item_codes(): void
    {
        $owner = $this->createAdmin('owner');

        $csv = implode("\n", [
            'No,Tanggal,Customer ID,Nama Customer,Kode Barang,Nama Barang,Qty,Satuan,Harga Beli,Harga Jual,Total Harga Beli,Total Harga Jual',
            '1009,01/09/2026,CU-10066,Esteje Laban,TY-102,Air Isi Ulang Toya+ 6k,6,Galon,2000,6000,12000,36000',
            '1010,12/09/2026,CU-10067,Pondok Bandengan,TY-202,Galon + Air Isi Ulang Toya+,2,Galon,43000,50000,86000,100000',
        ]);

        // Simulasikan ada customer & order lama CU-10066 yang masih bernama kode saja
        $legacyCust = Customer::create([
            'customer_code' => 'CU-10066',
            'name' => 'CU-10066',
            'phone' => 'WALKIN-CU-10066',
            'total_orders' => 1,
            'total_spent' => 12000,
        ]);
        $legacyOrder = Order::create([
            'order_number' => 'TY-20260901-LEGACY',
            'customer_id' => $legacyCust->id,
            'customer_name' => 'CU-10066',
            'customer_phone' => '6280000000000',
            'address' => 'Ambil sendiri di depot',
            'product_type' => 'isi_ulang',
            'qty_isi_ulang' => 2,
            'qty_galon_baru' => 0,
            'quantity' => 2,
            'unit_price' => 6000,
            'shipping_cost' => 0,
            'total' => 12000,
            'delivery_method' => 'ambil_sendiri',
            'payment_method' => 'tunai',
            'payment_status' => 'lunas',
            'status' => 'selesai',
            'is_manual' => true,
            'order_source' => 'langsung',
        ]);

        $file = UploadedFile::fake()->createWithContent('rekap-toya.csv', $csv);

        $res = $this->actingAs($owner)->post(route('admin.dashboard.import'), [
            'spreadsheet_file' => $file,
        ]);

        $res->assertRedirect();
        $res->assertSessionHas('success');

        $cust66 = Customer::where('customer_code', 'CU-10066')->first();
        $cust67 = Customer::where('customer_code', 'CU-10067')->first();

        $this->assertNotNull($cust66);
        $this->assertNotNull($cust67);
        $this->assertSame('Esteje Laban', $cust66->name);
        $this->assertSame('Pondok Bandengan', $cust67->name);
        $this->assertSame('Esteje Laban', $legacyOrder->fresh()->customer_name);

        $ord66 = Order::with('items')
            ->where('customer_id', $cust66->id)
            ->where('id', '!=', $legacyOrder->id)
            ->first();
        $ord67 = Order::with('items')->where('customer_id', $cust67->id)->first();

        $this->assertNotNull($ord66);
        $this->assertNotNull($ord67);
        $this->assertSame('Esteje Laban', $ord66->customer_name);
        $this->assertSame(36000, (int) $ord66->total);
        $this->assertSame('TY-102', $ord66->items->first()?->product_code);
        $this->assertSame(100000, (int) $ord67->total);
        $this->assertSame('TY-202', $ord67->items->first()?->product_code);
        $this->assertSame('galon_baru', $ord67->product_type);
        $this->assertSame(2, (int) $ord67->qty_galon_baru);

        // Quick order baru berikutnya otomatis pakai CU-10068 dan mencatat kode barang TY-202
        $quickRes = $this->actingAs($owner)->post(route('admin.orders.store'), [
            'is_quick_order' => 1,
            'customer_mode' => 'new',
            'customer_name' => 'Warung Sinar',
            'inventory_item_code' => 'TY-202',
            'qty_galon' => 1,
            'unit_price' => 50000,
            'delivery_method' => 'ambil_sendiri',
            'payment_method' => 'tunai',
        ]);
        $quickRes->assertRedirect(route('admin.orders.index'));

        $cust68 = Customer::where('name', 'Warung Sinar')->first();
        $this->assertNotNull($cust68);
        $this->assertSame('CU-10068', $cust68->customer_code);

        $ord68 = Order::with('items')->where('customer_id', $cust68->id)->first();
        $this->assertNotNull($ord68);
        $this->assertSame('TY-202', $ord68->items->first()?->product_code);
        $this->assertSame(1, (int) $ord68->qty_galon_baru);
    }

    public function test_can_delete_single_imported_spreadsheet_without_affecting_other_imports(): void
    {
        $owner = $this->createAdmin('owner');
        $manager = $this->createAdmin('manager');

        // 1. Buat 1 pesanan manual agar teruji tidak ikut terhapus
        $this->actingAs($owner)->post(route('admin.orders.store'), [
            'is_quick_order' => 1,
            'customer_mode' => 'new',
            'customer_name' => 'Pelanggan Manual Tetap',
            'qty_galon' => 1,
            'unit_price' => 7000,
            'delivery_method' => 'ambil_sendiri',
            'payment_method' => 'tunai',
        ])->assertRedirect();

        // 2. Impor file pertama (batch_satu.csv: 2 pelanggan, CU-10070 & CU-10071 + 1 pengeluaran)
        $csv1 = implode("\n", [
            'Tanggal,Customer ID,Nama Customer,Kode Barang,Qty,Total Harga Jual,Jenis Transaksi',
            '2026-09-01,CU-10070,Esteje Laban,TY-101,2,14000,Pemasukan',
            '2026-09-02,CU-10071,Toko Hanya Batch 1,TY-102,1,6000,Pemasukan',
            '2026-09-02,,Biaya BBM Impor,,0,-25000,Pengeluaran',
        ]);
        $this->actingAs($owner)->post(route('admin.dashboard.import'), [
            'spreadsheet_file' => UploadedFile::fake()->createWithContent('batch_satu.csv', $csv1),
        ])->assertSessionHas('success');

        // 3. Impor file kedua (batch_dua.csv: berbagi CU-10070 & pelanggan baru CU-10072)
        $csv2 = implode("\n", [
            'Tanggal,Customer ID,Nama Customer,Kode Barang,Qty,Total Harga Jual',
            '2026-09-05,CU-10070,Esteje Laban,TY-101,3,21000',
            '2026-09-06,CU-10072,Pondok Tetap,TY-103,4,20000',
        ]);
        $this->actingAs($owner)->post(route('admin.dashboard.import'), [
            'spreadsheet_file' => UploadedFile::fake()->createWithContent('batch_dua.csv', $csv2),
        ])->assertSessionHas('success');

        $log1 = ActivityLog::where('action', 'Impor Spreadsheet Penjualan')->where('target_ref', 'batch_satu.csv')->firstOrFail();
        $log2 = ActivityLog::where('action', 'Impor Spreadsheet Penjualan')->where('target_ref', 'batch_dua.csv')->firstOrFail();

        $page = $this->actingAs($owner)->get(route('admin.import-export.index'));
        $page->assertOk();
        $page->assertSee('batch_satu.csv');
        $page->assertSee('batch_dua.csv');
        $page->assertSee(route('admin.import-export.destroy-batch', $log1->id), false);

        // Manager read-only tidak boleh menghapus batch impor dan tidak melihat tombol Hapus
        $managerPage = $this->actingAs($manager)->get(route('admin.import-export.index'));
        $managerPage->assertOk();
        $managerPage->assertDontSee('deleteImportBatchForm-'.$log1->id, false);

        $managerDel = $this->actingAs($manager)->delete(route('admin.import-export.destroy-batch', $log1));
        $managerDel->assertRedirect();
        $managerDel->assertSessionHas('error');

        $this->assertSame(5, Order::count());
        $this->assertSame(1, Expense::count());

        // 4. Hapus hanya batch_satu.csv
        $delRes = $this->actingAs($owner)->delete(route('admin.import-export.destroy-batch', $log1));
        $delRes->assertRedirect(route('admin.import-export.index'));
        $delRes->assertSessionHas('success');

        // Pesanan & pengeluaran dari batch_satu.csv terhapus, namun batch_dua.csv + manual tetap utuh
        $this->assertNull(ActivityLog::find($log1->id));
        $this->assertNotNull(ActivityLog::find($log2->id));
        $this->assertSame(3, Order::count()); // 1 manual + 2 dari batch_dua.csv
        $this->assertSame(0, Expense::count());
        $this->assertDatabaseHas('orders', ['customer_name' => 'Pelanggan Manual Tetap']);
        $this->assertDatabaseHas('orders', ['customer_name' => 'Pondok Tetap', 'import_batch_id' => $log2->id]);

        // CU-10071 hanya ada di batch 1 -> terhapus; CU-10070 masih dipakai di batch 2 -> tetap ada dengan statistik terhitung ulang
        $this->assertDatabaseMissing('customers', ['customer_code' => 'CU-10071']);
        $custShared = Customer::where('customer_code', 'CU-10070')->first();
        $this->assertNotNull($custShared);
        $this->assertSame(1, (int) $custShared->total_orders);
        $this->assertSame(21000, (int) $custShared->total_spent);

        $afterPage = $this->actingAs($owner)->get(route('admin.import-export.index'));
        $afterPage->assertOk();
        $afterPage->assertDontSee('deleteImportBatchForm-'.$log1->id, false);
        $afterPage->assertSee('batch_dua.csv');
    }

    public function test_can_import_master_customer_spreadsheet_into_customers_and_sync_existing_orders(): void
    {
        $owner = $this->createAdmin('owner');

        // Pre-existing sales order with CU-10024 and placeholder phone/address
        $salesCsv = implode("\n", [
            'Tanggal,Customer ID,Nama Customer,Kode Barang,Qty,Total Harga Jual',
            '2026-09-01,CU-10024,Counter jeruk legi,TY-101,2,14000',
        ]);

        $this->actingAs($owner)->post(route('admin.dashboard.import'), [
            'spreadsheet_file' => UploadedFile::fake()->createWithContent('Data_Penjualan_TOYA.csv', $salesCsv),
        ])->assertSessionHas('success');

        $existingCust24 = Customer::where('customer_code', 'CU-10024')->firstOrFail();
        $this->assertFalse($existingCust24->hasRealPhone());
        $this->assertSame('WALKIN-CU-10024', $existingCust24->phone);
        $this->assertSame(1, Order::count());

        // Master Customer spreadsheet mirroring Data_Customer_TOYA.xlsx (shared phones + 'x' placeholders + both genders)
        $masterCsv = implode("\n", [
            'No,Customer ID,Nama Customer,Jenis Kelamin,Alamat,Nomor Telpon',
            '3,CU-10021,Kebab Juanda,Perempuan,Jl.Juanda,085179530195',
            '6,CU-10024,Counter jeruk legi,Perempuan,Jeruk legi,081542841060',
            '7,CU-10025,Rumah jeruk legi,Perempuan,Jeruk legi,081542841060',
            '14,CU-10032,Rista Cerme,Perempuan,x,x',
            '15,CU-10033,Budi.cutik,Laki - Laki,Jl Wayu rt 5/1,08818585066',
        ]);

        // 1. Preview endpoint classifies as customer data without sales/expense rows
        $previewRes = $this->actingAs($owner)->post(route('admin.dashboard.import-preview'), [
            'spreadsheet_file' => UploadedFile::fake()->createWithContent('Data_Customer_TOYA.csv', $masterCsv),
        ]);
        $previewRes->assertOk();
        $previewRes->assertJson([
            'ok' => true,
            'customer_count' => 5,
            'income_count' => 0,
            'expense_count' => 0,
        ]);

        // 2. Import endpoint populates/updates customers and creates zero fake orders
        $importRes = $this->actingAs($owner)->post(route('admin.dashboard.import'), [
            'spreadsheet_file' => UploadedFile::fake()->createWithContent('Data_Customer_TOYA.csv', $masterCsv),
        ]);
        $importRes->assertSessionHas('success');

        $this->assertSame(1, Order::count());
        $this->assertSame(5, Customer::count());

        // Shared phone number works for both distinct CU IDs without overwriting each other
        $cust24 = Customer::where('customer_code', 'CU-10024')->firstOrFail();
        $cust25 = Customer::where('customer_code', 'CU-10025')->firstOrFail();
        $this->assertSame('6281542841060', $cust24->phone);
        $this->assertSame('6281542841060', $cust25->phone);
        $this->assertSame('Jeruk legi', $cust24->address);
        $this->assertSame('perempuan', $cust24->gender);
        $this->assertSame('Rumah jeruk legi', $cust25->name);

        // Pre-existing order linked to CU-10024 gets real WhatsApp number and address synced
        $syncedOrder = Order::where('customer_id', $cust24->id)->firstOrFail();
        $this->assertSame('6281542841060', $syncedOrder->customer_phone);
        $this->assertSame('Jeruk legi', $syncedOrder->address);
        $this->assertSame('Counter jeruk legi', $syncedOrder->customer_name);

        // 'x' phone & 'x' address are treated as placeholder/null rather than literal 'x'
        $cust32 = Customer::where('customer_code', 'CU-10032')->firstOrFail();
        $this->assertFalse($cust32->hasRealPhone());
        $this->assertSame('WALKIN-CU-10032', $cust32->phone);
        $this->assertNull($cust32->address);

        // Gender 'Laki - Laki' normalizes to 'laki_laki'
        $cust33 = Customer::where('customer_code', 'CU-10033')->firstOrFail();
        $this->assertSame('laki_laki', $cust33->gender);
        $this->assertSame('628818585066', $cust33->phone);

        // 3. Deleting the master customer batch removes orderless imported customers while keeping CU-10024 (has existing order)
        $customerBatchLog = ActivityLog::where('action', 'Impor Spreadsheet Penjualan')
            ->where('target_ref', 'Data_Customer_TOYA.csv')
            ->firstOrFail();

        $this->actingAs($owner)->delete(route('admin.import-export.destroy-batch', $customerBatchLog))
            ->assertRedirect(route('admin.import-export.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('customers', ['customer_code' => 'CU-10024']);
        $this->assertDatabaseMissing('customers', ['customer_code' => 'CU-10021']);
        $this->assertDatabaseMissing('customers', ['customer_code' => 'CU-10025']);
        $this->assertDatabaseMissing('customers', ['customer_code' => 'CU-10032']);
        $this->assertDatabaseMissing('customers', ['customer_code' => 'CU-10033']);
    }

    public function test_courier_management_and_delivery_assignment_workflow(): void
    {
        $owner = $this->createAdmin('owner');
        $manager = $this->createAdmin('manager');

        // 1. Sidebar memuat menu Pengantar
        $dashboardPage = $this->actingAs($owner)->get(route('admin.dashboard'));
        $dashboardPage->assertOk();
        $dashboardPage->assertSee(route('admin.couriers.index'), false);
        $dashboardPage->assertSee('Pengantar');

        // 2. Halaman Pengantar menampilkan 3 staff bawaan (Dedi, Asep, Rini) & KPI
        $courierPage = $this->actingAs($owner)->get(route('admin.couriers.index'));
        $courierPage->assertOk();
        $courierPage->assertSee('Pengantar & Staff');
        $courierPage->assertSee('Dedi');
        $courierPage->assertSee('Asep');
        $courierPage->assertSee('Rini');
        $courierPage->assertSee('Tim Staff & Pengantar');
        $courierPage->assertSee('Antrean Tugas Pengantaran');
        $courierPage->assertSee('Rekap Antar & Titipan COD');

        // 3. Tambah Pengantar Baru
        $storeRes = $this->actingAs($owner)->post(route('admin.couriers.store'), [
            'name' => 'Budi Pengantar',
            'role_title' => 'Pengantar',
            'phone' => '081234567890',
            'vehicle_info' => 'Motor Box Roda 3',
            'assigned_area' => 'Desa Sukamaju',
            'notes' => 'Shift siang rute timur',
        ]);
        $storeRes->assertRedirect(route('admin.couriers.index', ['tab' => 'tim']));
        $storeRes->assertSessionHas('success');

        $budi = Courier::where('name', 'Budi Pengantar')->firstOrFail();
        $this->assertSame('6281234567890', $budi->phone);
        $this->assertSame('Motor Box Roda 3', $budi->vehicle_info);
        $this->assertTrue($budi->is_active);

        // 4. Update data Pengantar
        $updateRes = $this->actingAs($owner)->put(route('admin.couriers.update', $budi), [
            'name' => 'Budi Santoso',
            'role_title' => 'Pengantar',
            'phone' => '081234567899',
            'vehicle_info' => 'Tossa Roda 3',
            'assigned_area' => 'Desa Sukamaju & Sekitarnya',
            'notes' => 'Siap antar galon jumlah besar',
            'is_active' => 1,
        ]);
        $updateRes->assertRedirect(route('admin.couriers.index', ['tab' => 'tim']));
        $budi->refresh();
        $this->assertSame('Budi Santoso', $budi->name);
        $this->assertSame('Tossa Roda 3', $budi->vehicle_info);

        // 5. Buat pesanan delivery tanpa kurir (Belum ditentukan)
        $this->actingAs($owner)->post(route('admin.orders.store'), [
            'is_quick_order' => 1,
            'customer_mode' => 'new',
            'customer_name' => 'Ibu Ratna',
            'customer_phone' => '087700112233',
            'qty_galon' => 3,
            'unit_price' => 7000,
            'delivery_method' => 'diantar',
            'courier_name' => 'Belum ditentukan',
            'payment_method' => 'cod',
        ])->assertRedirect();

        $deliveryOrder = Order::where('customer_name', 'Ibu Ratna')->firstOrFail();
        $this->assertSame('diantar', $deliveryOrder->delivery_method);
        $this->assertNull($deliveryOrder->courier_name);

        // Tab tugas menampilkan antrean yang belum memiliki kurir
        $queuePage = $this->actingAs($owner)->get(route('admin.couriers.index', ['tab' => 'tugas']));
        $queuePage->assertOk();
        $queuePage->assertSee($deliveryOrder->order_number);
        $queuePage->assertSee('Ibu Ratna');

        // 6. Tugaskan pesanan ke Budi Santoso & langsung ubah status menjadi dikirim
        $assignRes = $this->actingAs($owner)->post(route('admin.couriers.assign'), [
            'order_id' => $deliveryOrder->id,
            'courier_name' => 'Budi Santoso',
            'next_status' => 'dikirim',
        ]);
        $assignRes->assertRedirect(route('admin.couriers.index', ['tab' => 'tugas']));

        $deliveryOrder->refresh();
        $this->assertSame('Budi Santoso', $deliveryOrder->courier_name);
        $this->assertSame('dikirim', $deliveryOrder->status);

        // 7. Selesaikan pengantaran dari halaman pengantar
        $completeRes = $this->actingAs($owner)->post(route('admin.couriers.complete', $deliveryOrder));
        $completeRes->assertRedirect(route('admin.couriers.index', ['tab' => 'tugas']));

        $deliveryOrder->refresh();
        $this->assertSame('selesai', $deliveryOrder->status);

        // 8. Tab rekap mencatat pengantaran dan titipan uang COD
        $recapPage = $this->actingAs($owner)->get(route('admin.couriers.index', ['tab' => 'rekap']));
        $recapPage->assertOk();
        $recapPage->assertSee('Budi Santoso');
        $recapPage->assertSee('Total Titipan COD / Tunai');
        $recapPage->assertSee('Rp 21.000');

        // 9. Manager (read-only) tidak boleh menambah atau menghapus kurir
        $managerPost = $this->actingAs($manager)->post(route('admin.couriers.store'), [
            'name' => 'Kurir Ilegal',
            'role_title' => 'Pengantar',
        ]);
        $managerPost->assertRedirect();
        $managerPost->assertSessionHas('error');
        $this->assertDatabaseMissing('couriers', ['name' => 'Kurir Ilegal']);
    }

    public function test_kasir_pos_interface_renders_and_processes_transactions_accurately(): void
    {
        $owner = $this->createAdmin('owner');

        // Setup customer Pak Dede (CU-10065) dengan kebiasaan harga Rp 7.000
        $dede = Customer::create([
            'customer_code' => 'CU-10065',
            'name' => 'Pak Dede',
            'phone' => '0813-2200-4412',
            'service_area' => 'Depot',
            'total_orders' => 1,
            'total_spent' => 14000,
        ]);

        $orderDede = Order::create([
            'order_number' => 'TY-DEDE-01',
            'customer_id' => $dede->id,
            'customer_name' => 'Pak Dede',
            'customer_phone' => '0813-2200-4412',
            'product_type' => 'isi_ulang',
            'qty_isi_ulang' => 2,
            'qty_galon_baru' => 0,
            'quantity' => 2,
            'unit_price' => 7000,
            'shipping_cost' => 0,
            'total' => 14000,
            'delivery_method' => 'ambil_sendiri',
            'payment_method' => 'tunai',
            'status' => 'selesai',
            'payment_status' => 'lunas',
        ]);
        $orderDede->forceFill([
            'created_at' => now()->subDays(5),
            'updated_at' => now()->subDays(5),
        ])->saveQuietly();

        // 1. Sidebar memuat menu Kasir
        $sidebarCheck = $this->actingAs($owner)->get(route('admin.dashboard'));
        $sidebarCheck->assertOk();
        $sidebarCheck->assertSee('Kasir');
        $sidebarCheck->assertSee(route('admin.kasir.index'));

        // 2. Halaman Kasir merender seluruh 4 blok sesuai mockup
        $kasirPage = $this->actingAs($owner)->get(route('admin.kasir.index'));
        $kasirPage->assertOk();
        $kasirPage->assertSee('Kasir Depot TOYA+');
        $kasirPage->assertSee('1. Pelanggan');
        $kasirPage->assertSee('Pelanggan lama');
        $kasirPage->assertSee('Pelanggan baru');
        $kasirPage->assertDontSee('Pelanggan umum');
        $kasirPage->assertSee('Pak Dede');
        $kasirPage->assertSee('CU-10065');
        $kasirPage->assertSee('0813-2200-4412');
        $kasirPage->assertSee('harga biasa');
        $kasirPage->assertSee('Cari pelanggan');

        $kasirPage->assertSee('2. Pilih barang');
        $kasirPage->assertSee('Isi Ulang');
        $kasirPage->assertSee('6.000');
        $kasirPage->assertSee('7.000');
        $kasirPage->assertSee('8.000');
        $kasirPage->assertSee('Beli Kemasan');
        $kasirPage->assertSee('10.000');

        $kasirPage->assertSee('3. Keranjang');
        $kasirPage->assertSee('Belum ada barang. Tekan salah satu tombol di atas.');

        $kasirPage->assertSee('4. Pembayaran');
        $kasirPage->assertSee('Rp 0');
        $kasirPage->assertSee('Keranjang masih kosong');
        $kasirPage->assertSee('Cash');
        $kasirPage->assertSee('QRIS');
        $kasirPage->assertSee('Transfer');
        $kasirPage->assertSee('Piutang');
        $kasirPage->assertSee('Uang diterima');
        $kasirPage->assertSee('Bayar dan cetak nota');

        // 3. Simpan transaksi tunai kasir via JSON (AJAX)
        $postRes = $this->actingAs($owner)->postJson(route('admin.kasir.store'), [
            'customer_mode' => 'existing',
            'selected_customer_id' => $dede->id,
            'payment_method' => 'tunai',
            'paid_amount' => 20000,
            'items' => [
                [
                    'product_code' => 'TY-101',
                    'product_name' => 'Air Isi Ulang Toya+ 7k',
                    'quantity' => 2,
                    'unit_price' => 7000,
                ],
            ],
        ]);

        $postRes->assertOk();
        $postRes->assertJsonPath('success', true);
        $postRes->assertJsonPath('nota_data.customer_name', 'Pak Dede');
        $postRes->assertJsonPath('nota_data.total', 14000);
        $postRes->assertJsonPath('nota_data.paid_amount', 20000);
        $postRes->assertJsonPath('nota_data.change_amount', 6000);

        // Verifikasi database
        $createdOrder = Order::where('customer_id', $dede->id)->latest('id')->first();
        $this->assertNotNull($createdOrder);
        $this->assertSame(14000, (int) $createdOrder->total);
        $this->assertSame('lunas', $createdOrder->payment_status);
        $this->assertSame('selesai', $createdOrder->status);
        $this->assertNotNull($createdOrder->invoice_number);
        $this->assertCount(1, $createdOrder->items);
        $this->assertSame('TY-101', $createdOrder->items->first()->product_code);

        $dede->refresh();
        $this->assertSame(2, (int) $dede->total_orders);
        $this->assertSame(28000, (int) $dede->total_spent);

        // 4. Transaksi Piutang (belum dibayar)
        $piutangRes = $this->actingAs($owner)->postJson(route('admin.kasir.store'), [
            'customer_mode' => 'existing',
            'selected_customer_id' => $dede->id,
            'payment_method' => 'piutang',
            'items' => [
                [
                    'product_code' => 'TY-104',
                    'product_name' => 'Air Isi Ulang Toya+ 8k',
                    'quantity' => 1,
                    'unit_price' => 8000,
                ],
            ],
        ]);

        $piutangRes->assertOk();
        $piutangOrder = Order::where('customer_id', $dede->id)->latest('id')->first();
        $this->assertSame('piutang', $piutangOrder->payment_method);
        $this->assertSame('belum_dibayar', $piutangOrder->payment_status);
        $this->assertSame(0, (int) $piutangOrder->paid_amount);

        // 5. Pencarian pelanggan cepat di endpoint live search
        $searchRes = $this->actingAs($owner)->getJson(route('admin.kasir.search-customers', ['q' => 'Dede']));
        $searchRes->assertOk();
        $searchRes->assertJsonFragment(['name' => 'Pak Dede', 'customer_code' => 'CU-10065']);
    }

    public function test_expenses_dedicated_page_with_monthly_and_yearly_filter_and_crud(): void
    {
        $owner = $this->createAdmin('owner');
        $staff = $this->createAdmin('staff');

        // 1. Kunjungi halaman Pengeluaran (kondisi awal kosong)
        $response = $this->actingAs($owner)->get(route('admin.expenses.index'));
        $response->assertOk();
        $response->assertSee('Pengeluaran');
        $response->assertSee('+ Catat pengeluaran');
        $response->assertSee('Pengeluaran per kategori');
        $response->assertSee('Laba kotor');
        $response->assertSee('Belum ada catatan pengeluaran');

        // 2. Catat pengeluaran baru (menguji input nominal dengan format ribuan bertitik "150.000")
        $storeRes = $this->actingAs($staff)->post(route('admin.expenses.store'), [
            'expense_date' => now()->format('Y-m-d'),
            'category' => 'perawatan_alat',
            'description' => 'Ganti filter cartridge sediment 5 mikron',
            'amount' => '150.000',
            'payment_method' => 'transfer',
        ]);
        $storeRes->assertRedirect(route('admin.expenses.index'));

        $this->assertDatabaseHas('expenses', [
            'description' => 'Ganti filter cartridge sediment 5 mikron',
            'amount' => 150000,
            'payment_method' => 'transfer',
        ]);

        $afterStore = $this->actingAs($owner)->get(route('admin.expenses.index'));
        $afterStore->assertSee('Ganti filter cartridge sediment 5 mikron');
        $afterStore->assertSee('Rp 150.000');

        // 3. Test Filter Tahunan (month=all)
        $yearlyRes = $this->actingAs($owner)->get(route('admin.expenses.index', [
            'month' => 'all',
            'year' => now()->year,
        ]));
        $yearlyRes->assertOk();
        $yearlyRes->assertSee('tahun ini');

        // 4. Hapus Pengeluaran
        $newExpense = Expense::where('description', 'Ganti filter cartridge sediment 5 mikron')->firstOrFail();
        $delRes = $this->actingAs($owner)->delete(route('admin.expenses.destroy', $newExpense));
        $delRes->assertRedirect(route('admin.expenses.index'));

        $this->assertDatabaseMissing('expenses', [
            'id' => $newExpense->id,
        ]);

        // 5. Catat pemasukan lain (menguji input nominal dengan format ribuan bertitik "25.000")
        $storeIncomeRes = $this->actingAs($staff)->post(route('admin.incomes.store'), [
            'income_date' => now()->format('Y-m-d'),
            'category' => 'tutup_segel',
            'description' => 'Penjualan 100 pcs tutup & segel galon',
            'amount' => '25.000',
            'payment_method' => 'tunai',
        ]);
        $storeIncomeRes->assertRedirect(route('admin.expenses.index'));

        $this->assertDatabaseHas('incomes', [
            'description' => 'Penjualan 100 pcs tutup & segel galon',
            'amount' => 25000,
            'payment_method' => 'tunai',
        ]);

        $afterIncomeStore = $this->actingAs($owner)->get(route('admin.expenses.index'));
        $afterIncomeStore->assertSee('Penjualan 100 pcs tutup & segel galon');
        $afterIncomeStore->assertSee('+ Catat pemasukan lain');
        $afterIncomeStore->assertSee('Pemasukan & Pengeluaran');

        // 6. Hapus pemasukan lain (Manager read-only, Owner berhasil)
        $newIncome = Income::where('description', 'Penjualan 100 pcs tutup & segel galon')->firstOrFail();
        $manager = $this->createAdmin('manager');
        $mgrDelRes = $this->actingAs($manager)->delete(route('admin.incomes.destroy', $newIncome));
        $mgrDelRes->assertRedirect(route('admin.expenses.index'));
        $this->assertDatabaseHas('incomes', ['id' => $newIncome->id]);

        $delIncomeRes = $this->actingAs($owner)->delete(route('admin.incomes.destroy', $newIncome));
        $delIncomeRes->assertRedirect(route('admin.expenses.index'));

        $this->assertDatabaseMissing('incomes', [
            'id' => $newIncome->id,
        ]);
    }

    public function test_incoming_orders_notification_card_and_accept_reject_actions(): void
    {
        $owner = $this->createAdmin('owner');
        $staff = $this->createAdmin('staff');

        // Buat pesanan status menunggu_konfirmasi
        $orderPending = Order::create([
            'order_number' => 'TY-TEST-INC01',
            'customer_name' => 'Bu Lilis',
            'customer_phone' => '085612345501',
            'address' => 'Dusun 2',
            'landmark' => 'Tolong antar sore',
            'product_type' => 'isi_ulang',
            'qty_isi_ulang' => 3,
            'qty_galon_baru' => 0,
            'quantity' => 3,
            'unit_price' => 8000,
            'shipping_cost' => 0,
            'total' => 24000,
            'delivery_method' => 'diantar',
            'payment_method' => 'transfer',
            'status' => 'menunggu_konfirmasi',
            'payment_status' => 'belum_dibayar',
            'order_source' => 'website',
        ]);

        $orderPending2 = Order::create([
            'order_number' => 'TY-TEST-INC02',
            'customer_name' => 'Pak Dede',
            'customer_phone' => '081322004412',
            'address' => 'Dusun 2',
            'product_type' => 'isi_ulang',
            'qty_isi_ulang' => 2,
            'qty_galon_baru' => 0,
            'quantity' => 2,
            'unit_price' => 8000,
            'shipping_cost' => 0,
            'total' => 16000,
            'delivery_method' => 'diantar',
            'payment_method' => 'tunai',
            'status' => 'menunggu_konfirmasi',
            'payment_status' => 'belum_dibayar',
            'order_source' => 'whatsapp',
        ]);

        // 1. Tampilan daftar pesanan menampilkan kartu notifikasi pesanan masuk hanya untuk Admin
        //    dan pesanan menunggu ACC TIDAK langsung masuk ke tabel daftar pesanan maupun KPI
        $response = $this->actingAs($owner)->get(route('admin.orders.index'));
        $response->assertOk();
        $response->assertSee('Pesanan masuk');
        $response->assertSee('Menunggu ACC Admin');
        $response->assertSee('Bu Lilis');
        $response->assertSee('Pak Dede');
        $response->assertSee('Website / WA');
        $response->assertSee('Terima');
        $response->assertSee('Tolak');
        $response->assertViewHas('orders', fn ($orders): bool => $orders->total() === 0);
        $response->assertViewHas('orderSummary', fn (array $summary): bool => $summary['total_orders'] === 0);

        // Staff tidak melihat kartu notifikasi pesanan masuk
        $staffView = $this->actingAs($staff)->get(route('admin.orders.index'));
        $staffView->assertOk();
        $staffView->assertDontSee('Menunggu ACC Admin');
        $staffView->assertDontSee('incomingOrdersBox');

        // 2. Staff tidak diizinkan menambahkan pesanan secara langsung
        $storeStaffRes = $this->actingAs($staff)->post(route('admin.orders.store'), [
            'is_quick_order' => 1,
            'customer_mode' => 'new',
            'customer_name' => 'Pelanggan Baru Staff',
            'customer_phone' => '081299998888',
            'qty_galon' => 1,
            'unit_price' => 5000,
            'delivery_method' => 'diantar',
            'address' => 'Dusun 3 Blok C',
            'payment_method' => 'tunai',
            'order_source' => 'whatsapp',
        ]);
        $storeStaffRes->assertRedirect();
        $storeStaffRes->assertSessionHas('error');

        $this->assertDatabaseMissing('orders', [
            'customer_name' => 'Pelanggan Baru Staff',
        ]);

        // 3. Admin menerima pesanan (ACC / Terima)
        $acceptRes = $this->actingAs($owner)->post(route('admin.orders.accept', $orderPending));
        $acceptRes->assertRedirect(route('admin.orders.index'));
        $acceptRes->assertSessionHas('success');

        $orderPending->refresh();
        $this->assertEquals('diproses', $orderPending->status);
        $this->assertNotNull($orderPending->processed_at);

        // Setelah diterima (ACC), pesanan baru masuk ke tabel pesanan & KPI
        $afterAcceptView = $this->actingAs($owner)->get(route('admin.orders.index'));
        $afterAcceptView->assertOk();
        $afterAcceptView->assertViewHas('orders', fn ($orders): bool => $orders->total() === 1);
        $afterAcceptView->assertViewHas('orderSummary', fn (array $summary): bool => $summary['total_orders'] === 1);

        // 4. Admin menolak pesanan (Tolak) dengan alasan
        $rejectRes = $this->actingAs($owner)->post(route('admin.orders.reject', $orderPending2), [
            'cancel_reason' => 'Stok habis sementara',
        ]);
        $rejectRes->assertRedirect(route('admin.orders.index'));
        $rejectRes->assertSessionHas('success');

        $orderPending2->refresh();
        $this->assertEquals('dibatalkan', $orderPending2->status);
        $this->assertEquals('Stok habis sementara', $orderPending2->cancel_reason);

        // Pesanan yang ditolak tidak masuk ke tabel pesanan maupun KPI
        $afterRejectView = $this->actingAs($owner)->get(route('admin.orders.index'));
        $afterRejectView->assertOk();
        $afterRejectView->assertViewHas('orders', fn ($orders): bool => $orders->total() === 1);
        $afterRejectView->assertViewHas('orderSummary', fn (array $summary): bool => $summary['total_orders'] === 1);
    }

    public function test_import_spreadsheet_detects_expense_and_income_and_saves_to_expenses_table(): void
    {
        $owner = $this->createAdmin('owner');

        // 1. Unduh template pengeluaran dan arus kas
        $expTemplateRes = $this->actingAs($owner)->get(route('admin.dashboard.import-template', ['type' => 'expenses']));
        $expTemplateRes->assertOk();
        $this->assertStringContainsString('template-impor-pengeluaran-toya.csv', (string) $expTemplateRes->headers->get('content-disposition'));

        $cashTemplateRes = $this->actingAs($owner)->get(route('admin.dashboard.import-template', ['type' => 'cashflow']));
        $cashTemplateRes->assertOk();
        $this->assertStringContainsString('template-impor-arus-kas-toya.csv', (string) $cashTemplateRes->headers->get('content-disposition'));

        // 2. Unggah file spreadsheet khusus pengeluaran (misal: Tanggal, Kategori, Keterangan, Pengeluaran, Metode)
        $csvExpenseContent = implode("\n", [
            'Tanggal,Kategori Pengeluaran,Keterangan,Pengeluaran,Metode Bayar',
            '2026-11-15,Bahan dan kemasan,Beli tutup dan segel galon 1000 pcs,350000,tunai',
            '2026-11-15,Upah dan antar,Bensin motor roda tiga operasional,45000,tunai',
            '2026-11-16,Perawatan alat,Ganti media filter pasir silika dan karbon aktif,250000,transfer',
        ]);
        $expenseFile = UploadedFile::fake()->createWithContent('rekap-pengeluaran-november.csv', $csvExpenseContent);

        // Pratinjau membaca file sebagai pengeluaran
        $previewRes = $this->actingAs($owner)->postJson(route('admin.dashboard.import-preview'), [
            'spreadsheet_file' => $expenseFile,
            'import_type' => 'auto',
        ]);
        $previewRes->assertOk();
        $previewRes->assertJson([
            'ok' => true,
            'expense_count' => 3,
            'income_count' => 0,
            'estimated_expense' => 645000,
        ]);

        // Simpan impor pengeluaran
        $importExpenseRes = $this->actingAs($owner)->post(route('admin.dashboard.import'), [
            'spreadsheet_file' => $expenseFile,
            'import_type' => 'auto',
        ]);
        $importExpenseRes->assertRedirect();
        $importExpenseRes->assertSessionHas('success');

        // Verifikasi masuk ke tabel expenses
        $this->assertDatabaseHas('expenses', [
            'description' => 'Beli tutup dan segel galon 1000 pcs',
            'amount' => 350000,
            'is_imported' => true,
        ]);
        $this->assertDatabaseHas('expenses', [
            'description' => 'Bensin motor roda tiga operasional',
            'amount' => 45000,
            'is_imported' => true,
        ]);
        $this->assertDatabaseHas('expenses', [
            'description' => 'Ganti media filter pasir silika dan karbon aktif',
            'amount' => 250000,
            'payment_method' => 'transfer',
            'is_imported' => true,
        ]);

        // 3. Unggah file arus kas campuran (Pemasukan dan Pengeluaran dalam satu sheet)
        $csvMixedContent = implode("\n", [
            'Tanggal,Jenis Transaksi,Keterangan / Pelanggan,Pemasukan,Pengeluaran,Metode Bayar',
            '2026-11-16,Pemasukan,Pak Hendra (5 galon),35000,0,tunai',
            '2026-11-16,Pengeluaran,Beli pulsa listrik depot,0,100000,transfer',
        ]);
        $mixedFile = UploadedFile::fake()->createWithContent('arus-kas-campuran.csv', $csvMixedContent);

        $mixedPreviewRes = $this->actingAs($owner)->postJson(route('admin.dashboard.import-preview'), [
            'spreadsheet_file' => $mixedFile,
            'import_type' => 'auto',
        ]);
        $mixedPreviewRes->assertOk();
        $mixedPreviewRes->assertJson([
            'ok' => true,
            'income_count' => 1,
            'expense_count' => 1,
            'estimated_income' => 35000,
            'estimated_expense' => 100000,
        ]);

        $importMixedRes = $this->actingAs($owner)->post(route('admin.dashboard.import'), [
            'spreadsheet_file' => $mixedFile,
            'import_type' => 'auto',
        ]);
        $importMixedRes->assertRedirect();
        $importMixedRes->assertSessionHas('success');

        // Pemasukan masuk ke orders
        $this->assertDatabaseHas('orders', [
            'customer_name' => 'Pak Hendra (5 galon)',
            'total' => 35000,
            'is_imported' => true,
        ]);

        // Pengeluaran masuk ke expenses
        $this->assertDatabaseHas('expenses', [
            'description' => 'Beli pulsa listrik depot',
            'amount' => 100000,
            'is_imported' => true,
        ]);
    }

    public function test_order_piutang_status_connects_to_customer_finance_and_agent(): void
    {
        $owner = $this->createAdmin('owner');
        Agent::query()->delete();
        Customer::query()->delete();
        Order::query()->delete();

        // 1. Buat Agen dan Pelanggan yang bersangkutan
        $agent = Agent::create([
            'name' => 'Toko Mitra Berkah',
            'phone' => '081234567890',
            'service_area' => 'Dusun 1',
            'special_price' => 6000,
            'monthly_gallons' => 50,
            'debt' => 0,
            'is_active' => true,
        ]);

        $customer = Customer::create([
            'customer_code' => 'CU-10999',
            'name' => 'Toko Mitra Berkah',
            'phone' => Order::normalizePhone('081234567890'),
            'service_area' => 'Dusun 1',
        ]);

        // 2. Buat Pesanan dengan status Piutang
        $order = Order::create([
            'order_number' => 'TY-TEST-PIUTANG-01',
            'customer_id' => $customer->id,
            'customer_name' => 'Toko Mitra Berkah',
            'customer_phone' => Order::normalizePhone('081234567890'),
            'total' => 30000,
            'unit_price' => 6000,
            'quantity' => 5,
            'qty_isi_ulang' => 5,
            'qty_galon_baru' => 0,
            'delivery_method' => 'diantar',
            'payment_method' => 'piutang',
            'payment_status' => 'belum_dibayar',
            'paid_amount' => 0,
            'status' => 'diproses',
            'is_manual' => true,
        ]);

        // 3. Verifikasi di Menu Pesanan: Tampil label Piutang
        $orderPage = $this->actingAs($owner)->get(route('admin.orders.index'));
        $orderPage->assertOk();
        $orderPage->assertSee('Piutang (1)');
        $orderPage->assertSee('TY-TEST-PIUTANG-01');
        $orderPage->assertSee('Toko Mitra Berkah');

        // 4. Verifikasi di Menu Pelanggan: Total piutang tersinkronisasi Rp 30.000
        $custPage = $this->actingAs($owner)->get(route('admin.customers.index'));
        $custPage->assertOk();
        $custPage->assertSee('Total piutang');
        $custPage->assertSee('Rp 30.000');
        $custPage->assertSee('Toko Mitra Berkah');

        // 5. Verifikasi di Menu Keuangan: Nominal piutang Rp 30.000 (di Tab Ringkasan Tahunan & Bulanan)
        $finYearly = $this->actingAs($owner)->get(route('admin.finance.index'));
        $finYearly->assertOk();
        $finYearly->assertSee('Total piutang');
        $finYearly->assertSee('Rp 30.000');

        $finMonthly = $this->actingAs($owner)->get(route('admin.finance.index', ['tab' => 'monthly']));
        $finMonthly->assertOk();
        $finMonthly->assertSee('Total piutang: Rp 30.000');
        $finMonthly->assertSee('Toko Mitra Berkah');

        // 6. Verifikasi di Menu Agen: Piutang agen otomatis terhubung Rp 30.000
        $agentPage = $this->actingAs($owner)->get(route('admin.agents.index'));
        $agentPage->assertOk();
        $agentPage->assertSee('Piutang agen');
        $agentPage->assertSee('Rp 30.000');
        $agentPage->assertSee('Toko Mitra Berkah');

        // 7. Sekarang lunasi pesanan tersebut (Terima Pembayaran)
        $payRes = $this->actingAs($owner)->post(route('admin.orders.payment', $order), [
            'payment_status' => 'lunas',
            'payment_method' => 'tunai',
            'paid_amount' => 30000,
        ]);
        $payRes->assertRedirect();

        // 8. Verifikasi setelah lunas, piutang di Agen, Pelanggan, dan Pesanan otomatis bersih / 0
        $order->refresh();
        $this->assertSame('lunas', $order->payment_status);

        $agentAfter = $this->actingAs($owner)->get(route('admin.agents.index'));
        $agentAfter->assertSee('Piutang agen');
        $agentAfter->assertSee('Rp 0');

        $custAfter = $this->actingAs($owner)->get(route('admin.customers.index'));
        $custAfter->assertSee('Rp 0');
    }

    public function test_stock_logs_can_be_deleted_individually_and_reset(): void
    {
        $owner = $this->createAdmin('owner');
        $manager = $this->createAdmin('manager');

        $log1 = StockLog::create([
            'stock_type' => 'air_siap',
            'movement_type' => 'keluar',
            'quantity' => -1,
            'balance_after' => 119,
            'description' => 'Otomatis keluar dari pesanan selesai TY-TEST-1',
            'created_by' => 'Admin',
        ]);

        $log2 = StockLog::create([
            'stock_type' => 'air_siap',
            'movement_type' => 'keluar',
            'quantity' => -2,
            'balance_after' => 117,
            'description' => 'Otomatis keluar dari pesanan selesai TY-TEST-2',
            'created_by' => 'Admin',
        ]);

        $page = $this->actingAs($owner)->get(route('admin.products-stock.index'));
        $page->assertOk();
        $page->assertSee('Reset riwayat');
        $page->assertSee('TY-TEST-1');
        $page->assertSee('TY-TEST-2');

        // Manager read-only tidak bisa hapus/reset
        $this->actingAs($manager)->delete(route('admin.products-stock.logs.destroy', $log1))->assertRedirect();
        $this->assertDatabaseHas('stock_logs', ['id' => $log1->id]);

        $this->actingAs($manager)->delete(route('admin.products-stock.logs.reset'))->assertRedirect();
        $this->assertDatabaseCount('stock_logs', 2);

        // Owner hapus 1 catatan
        $this->actingAs($owner)->delete(route('admin.products-stock.logs.destroy', $log1))
            ->assertRedirect(route('admin.products-stock.index'));
        $this->assertDatabaseMissing('stock_logs', ['id' => $log1->id]);
        $this->assertDatabaseHas('stock_logs', ['id' => $log2->id]);

        // Owner reset seluruh riwayat
        $this->actingAs($owner)->delete(route('admin.products-stock.logs.reset'))
            ->assertRedirect(route('admin.products-stock.index'));
        $this->assertDatabaseCount('stock_logs', 0);
    }

    public function test_attendance_camera_gps_geofencing_and_settings(): void
    {
        Storage::fake('public');

        $owner = $this->createAdmin('owner');
        $kasir = $this->createAdmin('kasir');
        $staff = $this->createAdmin('staff');

        // 1. Kasir, Staff, dan Admin dapat mengakses halaman Presensi
        $this->actingAs($kasir)->get(route('admin.attendance.index'))
            ->assertOk()
            ->assertSee('Absen Masuk (Selfie + GPS)')
            ->assertSee('Depot Air TOYA');

        $this->actingAs($staff)->get(route('admin.attendance.index'))
            ->assertOk()
            ->assertSee('Absen Masuk (Selfie + GPS)');

        $this->actingAs($owner)->get(route('admin.attendance.index'))
            ->assertOk()
            ->assertSee('Unduh Rekap Excel')
            ->assertSee('Tandai Alpa Hari Ini')
            ->assertSee('Pengaturan Presensi');

        $fakeSelfie = 'data:image/jpeg;base64,'.base64_encode(str_repeat('A', 200));

        // 2. Presensi di luar radius 30m harus ditolak server
        $farRes = $this->actingAs($kasir)->post(route('admin.attendance.clock'), [
            'action' => 'in',
            'latitude' => -7.6700000,
            'longitude' => 109.0400000,
            'photo_data' => $fakeSelfie,
        ]);
        $farRes->assertSessionHas('error');
        $this->assertDatabaseMissing('staff_attendances', ['staff_name' => $kasir->name]);

        // 3. Presensi Masuk tepat di titik Depot Air TOYA (-7.6659843, 109.0372358) berhasil
        $inRes = $this->actingAs($kasir)->post(route('admin.attendance.clock'), [
            'action' => 'in',
            'latitude' => -7.6659843,
            'longitude' => 109.0372358,
            'photo_data' => $fakeSelfie,
            'notes' => 'Shift pagi kasir',
        ]);
        $inRes->assertRedirect(route('admin.attendance.index'));
        $inRes->assertSessionHas('success');

        $record = StaffAttendance::where('user_id', $kasir->id)->firstOrFail();
        $this->assertSame('hadir', $record->status);
        $this->assertNotNull($record->check_in_at);
        $this->assertNotNull($record->check_in_photo);
        $this->assertSame(0, $record->check_in_distance);

        // 4. Presensi Pulang di dalam radius 30m berhasil
        $outRes = $this->actingAs($kasir)->post(route('admin.attendance.clock'), [
            'action' => 'out',
            'latitude' => -7.6659900,
            'longitude' => 109.0372400,
            'photo_data' => $fakeSelfie,
        ]);
        $outRes->assertRedirect(route('admin.attendance.index'));
        $record->refresh();
        $this->assertNotNull($record->check_out_at);
        $this->assertNotNull($record->check_out_photo);

        // 5. Admin ubah pengaturan presensi
        $setRes = $this->actingAs($owner)->post(route('admin.attendance.settings'), [
            'depot_name' => 'Depot Air TOYA Pusat',
            'depot_lat' => -7.6659843,
            'depot_lng' => 109.0372358,
            'radius_meters' => 30,
            'work_start' => '07:30',
            'work_end' => '16:30',
            'late_tolerance' => 10,
            'work_days' => 6,
        ]);
        $setRes->assertRedirect(route('admin.attendance.index'));
        $this->assertSame('07:30', StaffAttendance::config()['work_start']);

        // 6. Ekspor CSV bulanan berhasil
        $expRes = $this->actingAs($owner)->get(route('admin.attendance.export'));
        $expRes->assertOk();
    }

    public function test_quick_order_supports_direct_completed_and_backdated_purchase_recording(): void
    {
        $owner = $this->createAdmin('owner');
        $yesterday = now()->subDay()->toDateString();

        // 1. Tombol Tambah pesanan dan opsi Langsung Selesai tersedia di UI
        $page = $this->actingAs($owner)->get(route('admin.orders.index'));
        $page->assertOk();
        $page->assertSee('+ Tambah pesanan');
        $page->assertSee('Langsung Selesai (Kemarin / Beres)');
        $page->assertSee('Masuk Antrean (Diproses / Diantar)');

        // 2. Input pesanan dengan status 'selesai' dan tanggal kemarin
        $postRes = $this->actingAs($owner)->post(route('admin.orders.store'), [
            'is_quick_order' => 1,
            'customer_mode' => 'new',
            'customer_name' => 'Pak Bambang Kemarin',
            'customer_phone' => '081288776655',
            'order_date' => $yesterday,
            'order_status' => 'selesai',
            'qty_galon' => 2,
            'unit_price' => 6000,
            'delivery_method' => 'diantar',
            'courier_name' => 'Eko',
            'payment_method' => 'tunai',
        ]);
        $postRes->assertSessionDoesntHaveErrors();
        $postRes->assertRedirect(route('admin.orders.index'));
        $postRes->assertSessionHas('success');

        // 3. Pesanan langsung tersimpan dengan status 'selesai' tanpa melewati antrean proses/kirim
        $order = Order::where('customer_name', 'Pak Bambang Kemarin')->firstOrFail();
        $this->assertSame('selesai', $order->status);
        $this->assertSame('lunas', $order->payment_status);
        $this->assertSame('Eko', $order->courier_name);
        $this->assertSame($yesterday, $order->created_at->toDateString());
        $this->assertNotNull($order->completed_at);
        $this->assertNotNull($order->shipped_at);

        // 4. Riwayat stok tercatat dan tertanggal kemarin
        $stockLog = StockLog::where('order_id', $order->id)->first();
        if ($stockLog) {
            $this->assertSame(-2, (int) $stockLog->quantity);
            $this->assertSame($yesterday, $stockLog->created_at->toDateString());
        }
    }

    public function test_report_page_supports_input_pemasukan_lain(): void
    {
        $owner = $this->createAdmin('owner');

        // 1. Tombol + Input Pemasukan Lain ada di halaman Laporan
        $page = $this->actingAs($owner)->get(route('admin.reports.index'));
        $page->assertOk();
        $page->assertSee('+ Input Pemasukan Lain');
        $page->assertSee('+ Input Pengeluaran');

        // 2. Input pemasukan lain dari modal laporan
        $postRes = $this->actingAs($owner)->post(route('admin.finance.incomes.store'), [
            'category' => 'jual_galon_bekas',
            'amount' => '50.000',
            'income_date' => now()->toDateString(),
            'description' => 'Jual 5 galon rusak pecah',
            'payment_method' => 'tunai',
        ]);
        $postRes->assertSessionDoesntHaveErrors();
        $postRes->assertRedirect();
        $postRes->assertSessionHas('success');

        // 3. Data tersimpan di tabel incomes
        $this->assertDatabaseHas('incomes', [
            'category' => 'jual_galon_bekas',
            'amount' => 50000,
            'description' => 'Jual 5 galon rusak pecah',
            'payment_method' => 'tunai',
        ]);

        // 4. Kartu KPI "Pemasukan lain" terlihat di ringkasan tahunan
        $afterPage = $this->actingAs($owner)->get(route('admin.reports.index'));
        $afterPage->assertOk();
        $afterPage->assertSee('Pemasukan lain');
        $afterPage->assertSee('Rp 50.000');
    }

    public function test_custom_date_range_search_in_reports_and_expenses(): void
    {
        $owner = $this->createAdmin('owner');

        // Buat data pada tanggal 1 Nov 2026, 2 Nov 2026, dan 10 Nov 2026
        Expense::create([
            'category' => 'stok_air',
            'amount' => 25000,
            'expense_date' => '2026-11-02',
            'description' => 'Isi tangki 2 Nov',
            'created_by' => $owner->name,
        ]);
        Expense::create([
            'category' => 'bensin',
            'amount' => 15000,
            'expense_date' => '2026-11-10',
            'description' => 'Bensin motor 10 Nov',
            'created_by' => $owner->name,
        ]);

        Income::create([
            'category' => 'jual_galon_bekas',
            'amount' => 30000,
            'income_date' => '2026-11-02',
            'description' => 'Jual galon bekas 2 Nov',
            'created_by' => $owner->name,
        ]);
        Income::create([
            'category' => 'jasa_antar',
            'amount' => 20000,
            'income_date' => '2026-12-02',
            'description' => 'Jasa antar 2 Des',
            'created_by' => $owner->name,
        ]);

        // 1. Pencarian transaksi pengeluaran dan pemasukan berdasarkan rentang tanggal 1 Nov - 3 Nov 2026 di halaman Pengeluaran
        $expFilter = $this->actingAs($owner)->get(route('admin.expenses.index', [
            'date_from' => '2026-11-01',
            'date_to' => '2026-11-03',
        ]));
        $expFilter->assertOk();
        $expFilter->assertSee('Isi tangki 2 Nov');
        $expFilter->assertDontSee('Bensin motor 10 Nov');

        // Tab Pemasukan Lain pada rentang tanggal yang sama
        $incFilter = $this->actingAs($owner)->get(route('admin.expenses.index', [
            'tab' => 'pemasukan',
            'date_from' => '2026-11-01',
            'date_to' => '2026-11-03',
        ]));
        $incFilter->assertOk();
        $incFilter->assertSee('Jual galon bekas 2 Nov');
        $incFilter->assertDontSee('Jasa antar 2 Des');

        // Pencarian pemasukan pada tanggal tunggal: 2 Des 2026 - 2 Des 2026
        $singleDateFilter = $this->actingAs($owner)->get(route('admin.expenses.index', [
            'tab' => 'pemasukan',
            'date_from' => '2026-12-02',
            'date_to' => '2026-12-02',
        ]));
        $singleDateFilter->assertOk();
        $singleDateFilter->assertSee('Jasa antar 2 Des');
        $singleDateFilter->assertDontSee('Jual galon bekas 2 Nov');

        // 2. Pencarian berdasarkan rentang tanggal di halaman Laporan Keuangan
        $repFilter = $this->actingAs($owner)->get(route('admin.reports.index', [
            'date_from' => '2026-11-01',
            'date_to' => '2026-11-03',
        ]));
        $repFilter->assertOk();
        $repFilter->assertSee('Pemasukan Lain');
        $repFilter->assertSee('Rp 30.000');
        $repFilter->assertSee('Isi tangki 2 Nov');
        $repFilter->assertDontSee('Bensin motor 10 Nov');
    }

    public function test_thermal_invoice_print_view_matches_requested_receipt_format(): void
    {
        $owner = $this->createAdmin('owner');

        $order = Order::create([
            'order_number' => 'ORD-0136',
            'customer_name' => 'Pak Dede',
            'customer_phone' => '081234567890',
            'address' => 'Dusun 2',
            'service_area' => 'Dusun 2',
            'product_type' => 'isi_ulang',
            'qty_isi_ulang' => 4,
            'qty_galon_baru' => 0,
            'quantity' => 4,
            'unit_price' => 8000,
            'shipping_cost' => 2000,
            'total' => 34000,
            'paid_amount' => 34000,
            'payment_status' => 'lunas',
            'payment_method' => 'cod',
            'delivery_method' => 'diantar',
            'courier_name' => 'Pak Eko',
            'status' => 'selesai',
        ]);

        $response = $this->actingAs($owner)->get(route('admin.orders.print-invoice', ['order' => $order]));
        $response->assertOk();
        $response->assertSee('logo-toya-transparan.png');
        $response->assertSee('Mata Air Pegunungan');
        $response->assertSee('Jl. Wayu');
        $response->assertDontSee('Antrean No:');
        $response->assertSee('Nomor Nota');
        $response->assertSee('ID Pesanan');
        $response->assertSee('ORD-0136');
        $response->assertSee('Pak Dede');
        $response->assertSee('Pak Eko');
        $response->assertSee('Pengantaran Kurir');
        $response->assertSee('Dusun 2');
        $response->assertSee('Isi Ulang Galon');
        $response->assertSee('Subtotal');
        $response->assertSee('Ongkos Kirim');
        $response->assertSee('Total Belanja');
        $response->assertSee('Rp 34.000');
        $response->assertSee('Cash');
        $response->assertSee('Kembali');
        $response->assertSee('Terimakasih telah memilih toya');
    }

    public function test_courier_options_are_dynamically_integrated_with_active_couriers(): void
    {
        $owner = $this->createAdmin('owner');

        Courier::query()->delete();
        Courier::create([
            'name' => 'Eko',
            'role_title' => 'Pengantar',
            'is_active' => true,
        ]);

        $response = $this->actingAs($owner)->get(route('admin.orders.index'));
        $response->assertOk();
        $response->assertSee('data-courier="Eko"', false);
        $response->assertDontSee('data-courier="asep"', false);
        $response->assertDontSee('data-courier="Asep"', false);

        Courier::create([
            'name' => 'Budi',
            'role_title' => 'Pengantar',
            'is_active' => true,
        ]);

        $response2 = $this->actingAs($owner)->get(route('admin.orders.index'));
        $response2->assertSee('data-courier="Eko"', false);
        $response2->assertSee('data-courier="Budi"', false);

        $courierIndex = $this->actingAs($owner)->get(route('admin.couriers.index'));
        $courierIndex->assertOk();
        $courierIndex->assertSee('Galon Diantar 1 Minggu');
        $courierIndex->assertSee('Galon Diantar 1 Bulan');
    }

    public function test_owner_can_update_user_name_email_and_password(): void
    {
        $owner = $this->createAdmin('owner');
        $staff = $this->createAdmin('staff');

        // Check settings view displays edit button for owner
        $response = $this->actingAs($owner)->get(route('admin.settings.index', ['tab' => 'umum']));
        $response->assertOk();
        $response->assertSee('openEditUserModal', false);
        $response->assertSee('Edit Akun Pengguna');

        // Update name, email, and password
        $this->actingAs($owner)->put(route('admin.settings.users.update', $staff), [
            'name' => 'Dedi Perkasa',
            'email' => 'dedi.baru@toyaplus.id',
            'role' => 'staff',
            'password' => 'newpassword123',
            'is_active' => '1',
        ])->assertRedirect();

        $staff->refresh();
        $this->assertSame('Dedi Perkasa', $staff->name);
        $this->assertSame('dedi.baru@toyaplus.id', $staff->email);
        $this->assertTrue(Hash::check('newpassword123', $staff->password));

        // Update without changing password (password is optional)
        $this->actingAs($owner)->put(route('admin.settings.users.update', $staff), [
            'name' => 'Dedi Mantap',
            'email' => 'dedi.baru@toyaplus.id',
            'role' => 'kasir',
            'password' => '',
            'is_active' => '1',
        ])->assertRedirect();

        $staff->refresh();
        $this->assertSame('Dedi Mantap', $staff->name);
        $this->assertSame('kasir', $staff->role);
        $this->assertTrue(Hash::check('newpassword123', $staff->password));
    }

    public function test_owner_can_delete_user_account(): void
    {
        $owner = $this->createAdmin('owner');
        $staff = $this->createAdmin('staff');

        // Check settings view displays delete button for owner
        $response = $this->actingAs($owner)->get(route('admin.settings.index', ['tab' => 'umum']));
        $response->assertOk();
        $response->assertSee(route('admin.settings.users.destroy', $staff), false);
        $response->assertSee('Hapus');

        // Owner cannot delete self
        $this->actingAs($owner)->delete(route('admin.settings.users.destroy', $owner))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $owner->id]);

        // Owner can delete staff
        $staffId = $staff->id;
        $this->actingAs($owner)->delete(route('admin.settings.users.destroy', $staff))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('users', ['id' => $staffId]);
    }

    public function test_owner_can_upload_qris_and_logo_in_settings(): void
    {
        Storage::fake('public');
        $owner = $this->createAdmin('owner');
        $fakeQris = UploadedFile::fake()->image('qris_bca.png', 400, 400);
        $fakeLogo = UploadedFile::fake()->image('logo_depot.png', 200, 80);

        $response = $this->actingAs($owner)->post(route('admin.settings.update'), [
            'business_name' => 'TOYA+ Depot Air',
            'admin_wa' => '081234567890',
            'price_isi_ulang' => 8000,
            'price_galon_baru' => 10000,
            'base_shipping_cost' => 5000,
            'free_shipping_min_qty' => 5,
            'max_daily_orders' => 3,
            'service_areas_text' => "Tritih\nKarangtalun",
            'qris_file' => $fakeQris,
            'logo_file' => $fakeLogo,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $qrisPath = (string) Setting::getValue('qris_image');
        $logoPath = (string) Setting::getValue('app_logo');

        $this->assertStringContainsString('uploads/qris/', $qrisPath);
        $this->assertStringContainsString('uploads/logo/', $logoPath);

        // Bersihkan file testing fisik jika dibuat di public_path
        if (file_exists(public_path($qrisPath))) {
            @unlink(public_path($qrisPath));
        }
        if (file_exists(public_path($logoPath))) {
            @unlink(public_path($logoPath));
        }
    }

    public function test_courier_monthly_wage_cards_and_printable_payroll_slip(): void
    {
        $owner = $this->createAdmin('owner');

        // 1. Cek halaman pengantar menampilkan kartu kinerja upah
        $res = $this->actingAs($owner)->get(route('admin.couriers.index'));
        $res->assertOk();
        $res->assertSee('Kinerja &amp; Estimasi Upah Pengantar', false);
        $res->assertSee('Dedi');
        $res->assertSee('Slip Upah &amp; Gaji', false);

        // 2. Simpan rincian slip upah dengan tambahan & potongan
        $saveRes = $this->actingAs($owner)->post(route('admin.couriers.payroll.save'), [
            'courier_name' => 'Dedi',
            'month' => 11,
            'year' => 2026,
            'rate_per_gallon' => 500,
            'total_orders' => 2,
            'total_gallons' => 54,
            'base_wage' => 27000,
            'addition_titles' => ['Uang Bensin', 'Bonus Kerajinan'],
            'addition_amounts' => [20000, 10000],
            'deduction_titles' => ['Kasbon'],
            'deduction_amounts' => [15000],
            'notes' => 'Upah tunai bulan November diserahkan penuh',
        ]);

        $saveRes->assertRedirect();
        $saveRes->assertSessionHas('success');

        $this->assertDatabaseHas('courier_payrolls', [
            'courier_name' => 'Dedi',
            'month' => 11,
            'year' => 2026,
            'base_wage' => 27000,
            'total_additions' => 30000,
            'total_deductions' => 15000,
            'net_wage' => 42000,
        ]);

        // 3. Buka halaman slip cetak
        $slipRes = $this->actingAs($owner)->get(route('admin.couriers.payroll.slip', [
            'courier' => 'Dedi',
            'month' => 11,
            'year' => 2026,
        ]));

        $slipRes->assertOk();
        $slipRes->assertSee('Slip Upah &amp; Gaji Pengantar', false);
        $slipRes->assertSee('Dedi');
        $slipRes->assertSee('Uang Bensin');
        $slipRes->assertSee('Bonus Kerajinan');
        $slipRes->assertSee('Kasbon');
        $slipRes->assertSee('42.000');
    }

    public function test_export_features_support_all_scope_and_direct_buttons(): void
    {
        $owner = $this->createAdmin('owner');

        $customer = Customer::create([
            'customer_code' => 'CUST-EX-001',
            'name' => 'Budi Santoso',
            'phone' => '081234567890',
            'service_area' => 'Wilayah A',
            'address' => 'Jl. Mawar No. 12',
            'total_orders' => 1,
            'total_spent' => 18000,
        ]);

        $order = Order::create([
            'order_number' => 'ORD-TEST-EXP-01',
            'customer_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_phone' => $customer->phone,
            'delivery_method' => 'diantar',
            'status' => 'selesai',
            'payment_method' => 'tunai',
            'payment_status' => 'lunas',
            'quantity' => 2,
            'total' => 18000,
        ]);

        // 1. Ekspor data dengan scope=all dan year=all di halaman impor/ekspor
        $importExportPage = $this->actingAs($owner)->get(route('admin.import-export.index'));
        $importExportPage->assertOk();
        $importExportPage->assertSee('Semua Data (Keseluruhan Riwayat)');
        $importExportPage->assertSee('Semua Tahun');

        $exportAllReport = $this->actingAs($owner)->get(route('admin.reports.export', [
            'export_type' => 'sales',
            'scope' => 'all',
            'format' => 'csv',
        ]));
        $exportAllReport->assertOk();
        $this->assertStringContainsString('text/csv', (string) $exportAllReport->headers->get('content-type'));

        // 2. Ekspor pesanan langsung dari tombol halaman pesanan
        $ordersPage = $this->actingAs($owner)->get(route('admin.orders.index'));
        $ordersPage->assertOk();
        $ordersPage->assertSee('Ekspor Excel');

        $exportOrders = $this->actingAs($owner)->get(route('admin.orders.export'));
        $exportOrders->assertOk();
        $this->assertStringContainsString('text/csv', (string) $exportOrders->headers->get('content-type'));

        // 3. Ekspor pelanggan langsung dari tombol halaman pelanggan
        $customersPage = $this->actingAs($owner)->get(route('admin.customers.index'));
        $customersPage->assertOk();
        $customersPage->assertSee('Ekspor Excel');

        $exportCustomers = $this->actingAs($owner)->get(route('admin.customers.export'));
        $exportCustomers->assertOk();
        $this->assertStringContainsString('text/csv', (string) $exportCustomers->headers->get('content-type'));
    }

    public function test_target_profit_tab_displays_simplified_summary_and_saves_target(): void
    {
        $owner = $this->createAdmin('owner');

        $targetTab = $this->actingAs($owner)->get(route('admin.reports.index', [
            'tab' => 'target',
            'year' => 2026,
            'month' => 12,
        ]));

        $targetTab->assertOk();
        $targetTab->assertSee('Batas Balik Modal');
        $targetTab->assertSee('Rincian Hitungan per Galon');
        $targetTab->assertDontSee('Rekomendasi Keputusan');

        $saveRes = $this->actingAs($owner)->post(route('admin.reports.save-target'), [
            'year' => 2026,
            'month' => 12,
            'monthly_profit_target' => '4.500.000',
        ]);

        $saveRes->assertRedirect();
        $this->assertSame('4500000', Setting::getValue('monthly_profit_target'));
    }

    public function test_products_profitability_tab_displays_simplified_chart_and_table(): void
    {
        $owner = $this->createAdmin('owner');

        $productsTab = $this->actingAs($owner)->get(route('admin.reports.index', [
            'tab' => 'products',
            'year' => 2026,
        ]));

        $productsTab->assertOk();
        $productsTab->assertSee('Total modal (HPP)');
        $productsTab->assertSee('Laba kotor barang');
        $productsTab->assertSee('Modal vs profit per bulan (2026)');
        $productsTab->assertSee('Evaluasi margin &amp; keuntungan per barang', false);
        $productsTab->assertSee('TY-101');
        $productsTab->assertSee('TY-202');
        $productsTab->assertDontSee('Kontribusi omzet per barang');
        $productsTab->assertDontSee('<th>Catatan</th>', false);
    }
}
