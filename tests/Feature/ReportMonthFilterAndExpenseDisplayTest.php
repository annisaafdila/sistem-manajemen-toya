<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\Income;
use App\Models\Order;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportMonthFilterAndExpenseDisplayTest extends TestCase
{
    use RefreshDatabase;

    public function test_reports_page_filters_strictly_by_selected_month_and_shows_empty_when_no_data(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $year = 2026;

        // 1. Buat pesanan & pengeluaran hanya pada bulan Agustus (Bulan 8)
        $order = Order::create([
            'order_number' => 'ORD-20260801-001',
            'customer_name' => 'Pak Budi',
            'customer_phone' => '081234567890',
            'delivery_address' => 'Jl. Merdeka No. 1',
            'delivery_method' => 'diantar',
            'product_type' => 'isi_ulang',
            'quantity' => 10,
            'qty_isi_ulang' => 10,
            'qty_galon_baru' => 0,
            'unit_price' => 7000,
            'total' => 70000,
            'payment_method' => 'tunai',
            'payment_status' => 'lunas',
            'status' => 'selesai',
        ]);
        $order->created_at = Carbon::create($year, 8, 15, 10, 0, 0);
        $order->saveQuietly();

        Expense::create([
            'category' => 'bensin',
            'amount' => 25000,
            'expense_date' => Carbon::create($year, 8, 15)->toDateString(),
            'description' => 'Beli bensin motor kurir',
            'created_by' => $admin->name,
            'is_imported' => true,
        ]);

        // 2. Akses Laporan bulan Juli (Bulan 7 - Tidak ada data sama sekali)
        // Harus strictly kosong / 0, BUKAN fallback ke data tahunan
        $julyResponse = $this->actingAs($admin)->get(route('admin.reports.index', [
            'year' => $year,
            'month' => 7,
            'tab' => 'yearly',
        ]));

        $julyResponse->assertStatus(200);
        $julyResponse->assertSee('Bulan Juli '.$year);
        $julyData = $julyResponse->viewData('yearlyGallons');
        $this->assertEquals(0, $julyData);
        $this->assertEquals('Rp 0', $julyResponse->viewData('compactYearlyRevenue'));
        $this->assertEquals('Rp 0', $julyResponse->viewData('compactYearlyExpenses'));

        // 3. Akses Laporan bulan Agustus (Bulan 8 - Ada 10 galon & Rp 70.000 omzet & Rp 25.000 pengeluaran)
        $augustResponse = $this->actingAs($admin)->get(route('admin.reports.index', [
            'year' => $year,
            'month' => 8,
            'tab' => 'yearly',
        ]));

        $augustResponse->assertStatus(200);
        $augustResponse->assertSee('Bulan Agustus '.$year);
        $this->assertEquals(10, $augustResponse->viewData('yearlyGallons'));
        $this->assertEquals(70000, $augustResponse->viewData('yearlyRevenue'));
        $this->assertEquals(25000, $augustResponse->viewData('yearlyExpenses'));

        // 4. Akses Laporan "Semua bulan" (month=null)
        $allMonthsResponse = $this->actingAs($admin)->get(route('admin.reports.index', [
            'year' => $year,
            'tab' => 'yearly',
        ]));

        $allMonthsResponse->assertStatus(200);
        $allMonthsResponse->assertSee('Tahun '.$year);
        $this->assertEquals(10, $allMonthsResponse->viewData('yearlyGallons'));
    }

    public function test_expenses_page_shows_imported_badge_and_all_month_filtering(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $year = 2026;

        Expense::create([
            'category' => 'bensin',
            'amount' => 50000,
            'expense_date' => Carbon::create($year, 8, 20)->toDateString(),
            'description' => 'BBM Kurir Antar',
            'created_by' => $admin->name,
            'is_imported' => true,
        ]);

        // Cek halaman pengeluaran dengan filter bulan Agustus
        $response = $this->actingAs($admin)->get(route('admin.expenses.index', [
            'year' => $year,
            'month' => 8,
        ]));

        $response->assertStatus(200);
        $response->assertSee('BBM Kurir Antar');
        $response->assertSee('Semua Bulan (Tahun '.$year.')');

        // Cek filter 'all' (Semua bulan)
        $allResponse = $this->actingAs($admin)->get(route('admin.expenses.index', [
            'year' => $year,
            'month' => 'all',
        ]));

        $allResponse->assertStatus(200);
        $allResponse->assertSee('BBM Kurir Antar');

        // Cek persistensi session pengeluaran: saat berpindah ke menu lain dan kembali
        $ordersResponse = $this->actingAs($admin)->get(route('admin.orders.index'));
        $ordersResponse->assertStatus(200);

        $returnResponse = $this->actingAs($admin)->get(route('admin.expenses.index'));
        $returnResponse->assertStatus(200);
        $this->assertEquals('all', $returnResponse->viewData('selectedMonth'));
        $this->assertEquals($year, $returnResponse->viewData('selectedYear'));
    }

    public function test_report_kpi_cards_are_clickable_and_navigate_to_relevant_sections(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $year = 2026;
        $response = $this->actingAs($admin)->get(route('admin.reports.index', [
            'year' => $year,
            'tab' => 'yearly',
        ]));

        $response->assertStatus(200);

        // Pastikan kartu pengeluaran mengarah ke data pengeluaran
        $response->assertSee(route('admin.expenses.index', ['tab' => 'pengeluaran', 'year' => $year, 'month' => 'all']));

        // Pastikan kartu pemasukan lain mengarah ke data pemasukan lain
        $response->assertSee(route('admin.expenses.index', ['tab' => 'pemasukan', 'year' => $year, 'month' => 'all']));

        // Pastikan kartu piutang mengarah ke daftar pesanan belum lunas
        $response->assertSee(route('admin.orders.index', ['payment_status' => 'belum_lunas']));

        // Pastikan kartu galon terjual mengarah ke tab produk
        $response->assertSee(route('admin.reports.index', ['tab' => 'products', 'year' => $year]));

        // Pastikan kartu pelanggan baru mengarah ke tab pelanggan
        $response->assertSee(route('admin.reports.index', ['tab' => 'customers', 'year' => $year]));
    }

    public function test_report_remembers_selected_month_when_navigating_away_and_returning(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $year = 2026;

        // 1. User membuka laporan dan memilih bulan Agustus (month = 8)
        $augustResponse = $this->actingAs($admin)->get(route('admin.reports.index', [
            'year' => $year,
            'month' => 8,
            'tab' => 'yearly',
        ]));
        $augustResponse->assertStatus(200);
        $augustResponse->assertSee('Bulan Agustus '.$year);

        // 2. User pindah ke halaman lain (misalnya dashboard / pesanan)
        $ordersResponse = $this->actingAs($admin)->get(route('admin.orders.index'));
        $ordersResponse->assertStatus(200);

        // 3. User kembali membuka menu Laporan tanpa parameter query apapun di URL
        $returnResponse = $this->actingAs($admin)->get(route('admin.reports.index'));
        $returnResponse->assertStatus(200);

        // 4. Pastikan sistem tetap mengingat dan menampilkan bulan Agustus
        $returnResponse->assertSee('Bulan Agustus '.$year);
        $this->assertEquals(8, $returnResponse->viewData('selectedMonth'));

        // 5. Jika user memilih "Semua bulan" (month = ''), maka session bulan direset
        $resetResponse = $this->actingAs($admin)->get(route('admin.reports.index', [
            'month' => '',
        ]));
        $resetResponse->assertStatus(200);
        $this->assertNull($resetResponse->viewData('selectedMonth'));
    }

    public function test_report_monthly_rekap_table_contains_piutang_column_and_calculation(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $year = 2026;

        // Order lunas di bulan Oktober (Bulan 10): 50.000
        $orderPaid = Order::create([
            'order_number' => 'ORD-20261001-001',
            'customer_name' => 'Pak Joko',
            'customer_phone' => '081234567891',
            'delivery_address' => 'Jl. Mawar No. 1',
            'delivery_method' => 'diantar',
            'product_type' => 'isi_ulang',
            'quantity' => 5,
            'qty_isi_ulang' => 5,
            'qty_galon_baru' => 0,
            'unit_price' => 10000,
            'total' => 50000,
            'payment_method' => 'tunai',
            'payment_status' => 'lunas',
            'status' => 'selesai',
        ]);
        $orderPaid->created_at = Carbon::create($year, 10, 5, 10, 0, 0);
        $orderPaid->saveQuietly();

        // Order belum lunas / piutang di bulan Oktober (Bulan 10): 100.000
        $orderPiutang = Order::create([
            'order_number' => 'ORD-20261002-002',
            'customer_name' => 'Toko Barokah',
            'customer_phone' => '081234567892',
            'delivery_address' => 'Jl. Melati No. 2',
            'delivery_method' => 'diantar',
            'product_type' => 'isi_ulang',
            'quantity' => 10,
            'qty_isi_ulang' => 10,
            'qty_galon_baru' => 0,
            'unit_price' => 10000,
            'total' => 100000,
            'payment_method' => 'piutang',
            'payment_status' => 'belum_dibayar',
            'status' => 'proses',
        ]);
        $orderPiutang->created_at = Carbon::create($year, 10, 10, 10, 0, 0);
        $orderPiutang->saveQuietly();

        $response = $this->actingAs($admin)->get(route('admin.reports.index', [
            'year' => $year,
            'tab' => 'yearly',
        ]));

        $response->assertStatus(200);
        $response->assertSee('<th class="num">Piutang</th>', false);
        $response->assertSee('<th class="num">Laba Real</th>', false);
        $response->assertSee('<th class="num">Laba Setelah Piutang Dibayar</th>', false);

        $monthlyReport = $response->viewData('monthlyReport');
        $this->assertNotEmpty($monthlyReport);

        // Cari data bulan Oktober (index 9 atau month 10)
        $octoberData = collect($monthlyReport)->firstWhere('month', 10);
        $this->assertNotNull($octoberData);
        $this->assertEquals(50000, $octoberData['income']);
        $this->assertEquals(100000, $octoberData['piutang']);
        $this->assertEquals(150000, $octoberData['omzet']);
        $this->assertEquals(50000, $octoberData['profit']);
        $this->assertEquals(150000, $octoberData['profit_after_receivable']);

        // Pastikan tampilan memuat angka piutang dan laba setelah piutang
        $response->assertSee('Rp 100.000');
        $response->assertSee('Rp 150.000');
    }

    public function test_expenses_breakdown_specifies_kasbon_and_marketing_instead_of_generic_lain_lain(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        Expense::create([
            'category' => 'kasbon',
            'amount' => 500000,
            'expense_date' => '2026-10-15',
            'description' => 'Bon pak eko',
            'created_by' => $admin->name,
        ]);

        Expense::create([
            'category' => 'marketing',
            'amount' => 1000000,
            'expense_date' => '2026-10-20',
            'description' => 'Beban marketing',
            'created_by' => $admin->name,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.expenses.index', [
            'year' => 2026,
            'month' => 'all',
        ]));

        $response->assertStatus(200);
        $response->assertSee('Kasbon Karyawan (Bon Pak Eko)');
        $response->assertSee('Beban Marketing & Promosi');
        $response->assertDontSee('Lain-lain');

        $breakdown = $response->viewData('categoryBreakdown');
        $this->assertArrayHasKey('kasbon', $breakdown);
        $this->assertEquals('Kasbon Karyawan (Bon Pak Eko)', $breakdown['kasbon']['label']);
        $this->assertEquals(500000, $breakdown['kasbon']['amount']);

        $this->assertArrayHasKey('marketing', $breakdown);
        $this->assertEquals('Beban Marketing & Promosi', $breakdown['marketing']['label']);
        $this->assertEquals(1000000, $breakdown['marketing']['amount']);
    }

    public function test_dashboard_and_report_income_match_for_paid_partial_piutang_and_other_income(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        // 1. Order lunas Oktober: Rp 50.000
        $paidOrder = Order::create([
            'order_number' => 'ORD-SYNC-001',
            'customer_name' => 'Bu Lunas',
            'customer_phone' => '081200001111',
            'delivery_method' => 'diantar',
            'product_type' => 'isi_ulang',
            'quantity' => 5,
            'qty_isi_ulang' => 5,
            'unit_price' => 10000,
            'total' => 50000,
            'payment_method' => 'tunai',
            'payment_status' => 'lunas',
            'paid_amount' => 50000,
            'status' => 'selesai',
        ]);
        $paidOrder->forceFill(['created_at' => '2026-10-05 10:00:00'])->saveQuietly();

        // 2. Order selesai diantar namun belum dibayar (Piutang): Rp 80.000
        $piutangOrder = Order::create([
            'order_number' => 'ORD-SYNC-002',
            'customer_name' => 'Pak Piutang',
            'customer_phone' => '081200002222',
            'delivery_method' => 'diantar',
            'product_type' => 'isi_ulang',
            'quantity' => 8,
            'qty_isi_ulang' => 8,
            'unit_price' => 10000,
            'total' => 80000,
            'payment_method' => 'piutang',
            'payment_status' => 'belum_dibayar',
            'paid_amount' => 0,
            'status' => 'selesai',
        ]);
        $piutangOrder->forceFill(['created_at' => '2026-10-08 10:00:00'])->saveQuietly();

        // 3. Order bayar sebagian November: Total Rp 60.000, baru dibayar Rp 25.000
        $partialOrder = Order::create([
            'order_number' => 'ORD-SYNC-003',
            'customer_name' => 'Bu Sebagian',
            'customer_phone' => '081200003333',
            'delivery_method' => 'diantar',
            'product_type' => 'isi_ulang',
            'quantity' => 6,
            'qty_isi_ulang' => 6,
            'unit_price' => 10000,
            'total' => 60000,
            'payment_method' => 'transfer',
            'payment_status' => 'sebagian',
            'paid_amount' => 25000,
            'status' => 'diproses',
        ]);
        $partialOrder->forceFill(['created_at' => '2026-11-10 10:00:00'])->saveQuietly();

        // 4. Pemasukan lain non-galon Oktober: Rp 30.000
        Income::create([
            'category' => 'jual_galon_bekas',
            'amount' => 30000,
            'income_date' => '2026-10-12',
            'description' => 'Jual galon bekas',
            'payment_method' => 'tunai',
            'created_by' => $admin->name,
        ]);

        // Cek Tahunan 2026: 50.000 + 25.000 + 30.000 = 105.000 (Piutang: 80.000 + 35.000 = 115.000)
        $dashYear = $this->actingAs($admin)->get(route('admin.dashboard', ['year' => 2026]));
        $repYear = $this->actingAs($admin)->get(route('admin.reports.index', ['year' => 2026, 'tab' => 'yearly']));

        $dashYear->assertOk();
        $repYear->assertOk();
        $this->assertEquals(105000, $dashYear->viewData('yearlyRevenue'));
        $this->assertEquals($repYear->viewData('yearlyRevenue'), $dashYear->viewData('yearlyRevenue'));
        $this->assertEquals($repYear->viewData('yearlyPiutang'), $dashYear->viewData('yearlyPiutang'));

        $dashOctSeries = collect($dashYear->viewData('monthlySeries'))->firstWhere('month', 10);
        $repOctRow = collect($repYear->viewData('monthlyReport'))->firstWhere('month', 10);
        $this->assertEquals(80000, $dashOctSeries['income']);
        $this->assertEquals($repOctRow['income'], $dashOctSeries['income']);

        // Cek Bulan Oktober 2026: 50.000 + 30.000 = 80.000
        $dashOct = $this->actingAs($admin)->get(route('admin.dashboard', ['year' => 2026, 'month' => 10]));
        $repOct = $this->actingAs($admin)->get(route('admin.reports.index', ['year' => 2026, 'month' => 10, 'tab' => 'yearly']));
        $repOctMonthly = $this->actingAs($admin)->get(route('admin.reports.index', [
            'year' => 2026,
            'tab' => 'monthly',
            'period' => 'custom',
            'date_from' => '2026-10-01',
            'date_to' => '2026-10-31',
        ]));

        $this->assertEquals(80000, $dashOct->viewData('yearlyRevenue'));
        $this->assertEquals($repOct->viewData('yearlyRevenue'), $dashOct->viewData('yearlyRevenue'));
        $this->assertEquals(80000, $repOctMonthly->viewData('realizedRevenue'));
    }
}
