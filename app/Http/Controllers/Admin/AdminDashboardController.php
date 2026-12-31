<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\GallonLoan;
use App\Models\Income;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Setting;
use App\Models\StockLog;
use App\Support\AdminBootstrap;
use App\Support\ChartFormatter;
use App\Support\SpreadsheetReportImporter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminDashboardController extends Controller
{
    /**
     * Menampilkan Dashboard Analitik Tahunan & Ringkasan Operasional TOYA+.
     */
    public function index(Request $request)
    {
        AdminBootstrap::ensureCatalogAndSettings();

        $currentYear = (int) now()->year;
        $rawYear = $request->query('year', $request->query('tahun', $currentYear));
        $selectedYear = (int) $rawYear;
        if ($selectedYear < 2020 || $selectedYear > $currentYear + 2) {
            $selectedYear = $currentYear;
        }

        $rawMonth = (int) $request->query('month', $request->query('bulan', 0));
        $selectedMonth = ($rawMonth >= 1 && $rawMonth <= 12) ? $rawMonth : null;

        // Kumpulkan daftar tahun yang tersedia dari data pesanan & pengeluaran
        $availableYears = ChartFormatter::availableYears($selectedYear);
        $monthOptions = ChartFormatter::monthNames();

        // 1. Data Tahunan untuk Grafik 12 Bulan & KPI (mengikuti filter bulan bila dipilih)
        $yearlyOrders = Order::query()
            ->whereYear('created_at', $selectedYear)
            ->whereNotIn('status', ['dibatalkan', 'menunggu_konfirmasi'])
            ->get([
                'id',
                'customer_id',
                'customer_name',
                'customer_phone',
                'total',
                'paid_amount',
                'payment_status',
                'status',
                'quantity',
                'qty_isi_ulang',
                'qty_galon_baru',
                'created_at',
            ]);

        $yearlyOrderTotal = 0;
        $yearlyOrderPaid = 0;
        $yearlyPiutang = 0;
        $yearlyGallons = 0;

        $monthNames = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        $monthlySeries = [];
        foreach ($monthNames as $mNum => $mLabel) {
            $monthlySeries[$mNum] = [
                'month' => $mNum,
                'label' => $mLabel,
                'income' => 0,
                'expense' => 0,
                'gallons' => 0,
                'orders' => 0,
            ];
        }

        $monthlyCustomerPhones = [];

        foreach ($yearlyOrders as $ord) {
            $qty = max((int) $ord->quantity, (int) ($ord->qty_isi_ulang + $ord->qty_galon_baru));
            $m = $ord->created_at ? (int) $ord->created_at->month : (int) now()->month;
            $matchesSelectedPeriod = $selectedMonth === null || $m === $selectedMonth;

            $orderTotal = (int) $ord->total;
            $orderReceivable = (int) $ord->remainingReceivable();
            $orderPaid = max(0, $orderTotal - $orderReceivable);

            if ($matchesSelectedPeriod) {
                $yearlyOrderTotal += $orderTotal;
                $yearlyOrderPaid += $orderPaid;
                $yearlyPiutang += $orderReceivable;
                $yearlyGallons += $qty;

                $phone = trim((string) $ord->customer_phone);
                if (! empty($ord->customer_id)) {
                    $monthlyCustomerPhones['cust:'.$ord->customer_id] = true;
                } elseif ($phone !== '' && ! in_array($phone, ['6280000000000', '080000000000'], true) && ! str_starts_with($phone, 'WALKIN-')) {
                    $monthlyCustomerPhones[$phone] = true;
                } elseif (trim((string) $ord->customer_name) !== '') {
                    $monthlyCustomerPhones['name:'.strtolower(trim((string) $ord->customer_name))] = true;
                }
            }

            if (isset($monthlySeries[$m])) {
                $monthlySeries[$m]['income'] += $orderPaid;
                $monthlySeries[$m]['gallons'] += $qty;
                $monthlySeries[$m]['orders']++;
            }
        }

        // Pemasukan lain non-galon (tabel incomes) disinkronkan dengan Laporan Keuangan
        $yearlyOtherIncome = 0;
        try {
            if (Schema::hasTable('incomes')) {
                $incomeRows = Income::query()
                    ->whereYear('income_date', $selectedYear)
                    ->get(['amount', 'income_date']);

                foreach ($incomeRows as $inc) {
                    $amt = (int) $inc->amount;
                    $m = $inc->income_date ? (int) $inc->income_date->month : (int) now()->month;
                    if ($selectedMonth === null || $m === $selectedMonth) {
                        $yearlyOtherIncome += $amt;
                    }
                    if (isset($monthlySeries[$m])) {
                        $monthlySeries[$m]['income'] += $amt;
                    }
                }
            }
        } catch (\Throwable) {
        }

        $yearlyRealized = $yearlyOrderPaid + $yearlyOtherIncome;
        $yearlyRevenue = $yearlyRealized;
        $yearlySalesTotal = $yearlyOrderTotal + $yearlyOtherIncome;

        // Pengeluaran tahun berjalan (dan bulan terpilih bila ada)
        $yearlyExpenses = 0;
        try {
            if (Schema::hasTable('expenses')) {
                $expenseRows = Expense::query()
                    ->whereYear('expense_date', $selectedYear)
                    ->get(['amount', 'expense_date']);

                foreach ($expenseRows as $exp) {
                    $m = $exp->expense_date ? (int) $exp->expense_date->month : (int) now()->month;
                    if ($selectedMonth === null || $m === $selectedMonth) {
                        $yearlyExpenses += (int) $exp->amount;
                    }
                    if (isset($monthlySeries[$m])) {
                        $monthlySeries[$m]['expense'] += (int) $exp->amount;
                    }
                }
            }
        } catch (\Throwable) {
        }

        // Hitung Pelanggan Aktif
        $activeCustomersCount = 0;
        if ($selectedMonth !== null) {
            $activeCustomersCount = count($monthlyCustomerPhones);
        } else {
            try {
                if (Schema::hasTable('customers')) {
                    $activeCustomersCount = Customer::where('is_blocked', false)->count();
                }
                if ($activeCustomersCount === 0) {
                    $activeCustomersCount = Order::whereNotIn('status', ['dibatalkan', 'menunggu_konfirmasi'])
                        ->whereNotIn('customer_phone', ['6280000000000', '080000000000', ''])
                        ->distinct('customer_phone')
                        ->count('customer_phone');
                }
            } catch (\Throwable) {
            }
        }

        // Skala sumbu Y untuk Grafik Pemasukan & Pengeluaran serta Grafik Galon
        $maxMoneyValue = 0;
        $maxGallonValue = 0;
        foreach ($monthlySeries as $item) {
            $maxMoneyValue = max($maxMoneyValue, $item['income'], $item['expense']);
            $maxGallonValue = max($maxGallonValue, $item['gallons']);
        }

        $moneyScale = $this->buildNiceAxisScale($maxMoneyValue, 3, 6000000);
        $gallonScale = $this->buildNiceAxisScale($maxGallonValue, 3, 600);

        foreach ($monthlySeries as &$row) {
            $row['income_pct'] = $row['income'] > 0 ? min(100, max(3, round(($row['income'] / $moneyScale['max']) * 100, 1))) : 0;
            $row['expense_pct'] = $row['expense'] > 0 ? min(100, max(3, round(($row['expense'] / $moneyScale['max']) * 100, 1))) : 0;
        }
        unset($row);

        // Pelanggan Loyal (Top pelanggan tersinkron dari order sah pada periode terpilih)
        $loyalCustomers = collect();
        try {
            $loyalCustomers = $this->computeLoyalCustomers($selectedYear, $selectedMonth);

            if ($loyalCustomers->isEmpty() && $selectedMonth === null) {
                $loyalCustomers = $this->computeLoyalCustomers(null, null);
            }
        } catch (\Throwable) {
        }

        // Ringkasan Operasional Harian & Pesanan Terbaru (Pendukung TOYA+)
        $today = now()->toDateString();
        $totalTodayOrders = Order::whereDate('created_at', $today)
            ->whereNotIn('status', ['dibatalkan', 'menunggu_konfirmasi'])
            ->count();
        $newUnprocessedOrders = Order::where('status', 'menunggu_konfirmasi')->count();
        $completedOrders = Order::where('status', 'selesai')->count();
        $todaySalesTotal = (int) Order::whereDate('created_at', $today)
            ->whereNotIn('status', ['dibatalkan', 'menunggu_konfirmasi'])
            ->sum('total');

        $stockWaterReady = (int) Setting::getValue('stock_water_ready', 120);
        $stockEmptyGallons = (int) Setting::getValue('stock_empty_gallons', 80);
        $totalBorrowedGallons = 0;
        try {
            if (Schema::hasTable('gallon_loans')) {
                $totalBorrowedGallons = (int) GallonLoan::whereIn('status', ['dipinjam', 'sebagian_kembali'])
                    ->selectRaw('COALESCE(SUM(quantity_loaned - quantity_returned), 0) as rem')
                    ->value('rem');
            }
        } catch (\Throwable) {
        }

        $recentOrders = Order::with(['customer', 'items'])
            ->whereNotIn('status', ['dibatalkan', 'menunggu_konfirmasi'])
            ->whereYear('created_at', $selectedYear)
            ->when($selectedMonth !== null, fn ($q) => $q->whereMonth('created_at', $selectedMonth))
            ->latest('created_at')
            ->latest('id')
            ->limit(6)
            ->get();

        $overdueThreshold = now()->subDays(30);
        $overduePiutangOrders = Order::query()
            ->where('payment_status', '!=', 'lunas')
            ->whereNotIn('status', ['dibatalkan', 'menunggu_konfirmasi'])
            ->where(function ($q) use ($overdueThreshold) {
                $q->where(function ($q2) use ($overdueThreshold) {
                    $q2->whereNotNull('invoice_date')
                        ->whereDate('invoice_date', '<=', $overdueThreshold);
                })->orWhere(function ($q2) use ($overdueThreshold) {
                    $q2->whereNull('invoice_date')
                        ->whereDate('created_at', '<=', $overdueThreshold);
                });
            })
            ->get();
        $overduePiutangCount = $overduePiutangOrders->count();
        $overduePiutangAmount = (int) $overduePiutangOrders->sum(fn ($o) => $o->remainingReceivable());

        return view('admin.dashboard', [
            'selectedYear' => $selectedYear,
            'selectedMonth' => $selectedMonth,
            'availableYears' => $availableYears,
            'monthOptions' => $monthOptions,
            'yearlyRevenue' => $yearlyRevenue,
            'yearlyRealized' => $yearlyRealized,
            'yearlySalesTotal' => $yearlySalesTotal,
            'yearlyPiutang' => $yearlyPiutang,
            'yearlyOtherIncome' => $yearlyOtherIncome,
            'pureOrderRevenue' => $yearlyOrderPaid,
            'compactRevenue' => $this->formatCompactRupiah($yearlyRevenue),
            'yearlyExpenses' => $yearlyExpenses,
            'compactExpenses' => $this->formatCompactRupiah($yearlyExpenses),
            'yearlyGallons' => $yearlyGallons,
            'activeCustomersCount' => $activeCustomersCount,
            'monthlySeries' => array_values($monthlySeries),
            'moneyScale' => $moneyScale,
            'gallonScale' => $gallonScale,
            'loyalCustomers' => $loyalCustomers,
            'totalTodayOrders' => $totalTodayOrders,
            'newUnprocessedOrders' => $newUnprocessedOrders,
            'completedOrders' => $completedOrders,
            'todaySalesTotal' => $todaySalesTotal,
            'stockWaterReady' => $stockWaterReady,
            'stockEmptyGallons' => $stockEmptyGallons,
            'totalBorrowedGallons' => $totalBorrowedGallons,
            'recentOrders' => $recentOrders,
            'overduePiutangCount' => $overduePiutangCount,
            'overduePiutangAmount' => $overduePiutangAmount,
        ]);
    }

    /**
     * Menampilkan halaman khusus Impor / ekspor spreadsheet dan Reset Data.
     */
    public function importExport(Request $request): View
    {
        AdminBootstrap::ensureCatalogAndSettings();

        $currentYear = (int) now()->year;
        $selectedYear = (int) $request->query('year', $currentYear);
        if ($selectedYear < 2020 || $selectedYear > $currentYear + 2) {
            $selectedYear = $currentYear;
        }

        $availableYears = ChartFormatter::availableYears($selectedYear);
        $importHistories = collect();

        try {
            if (Schema::hasTable('activity_logs')) {
                $importHistories = ActivityLog::query()
                    ->where('action', 'Impor Spreadsheet Penjualan')
                    ->latest('id')
                    ->limit(25)
                    ->get()
                    ->map(function (ActivityLog $log): array {
                        $rowsCount = 0;
                        if (preg_match('/mengimpor\s+(\d+)\s+(?:transaksi|data)/i', (string) $log->description, $m)) {
                            $rowsCount = (int) $m[1];
                        }

                        $fileLabel = $log->target_ref;
                        if (! $fileLabel && preg_match('/dari\s+([^\s(]+\.[a-z0-9]+)/i', (string) $log->description, $mf)) {
                            $fileLabel = $mf[1];
                        }

                        return [
                            'id' => (int) $log->id,
                            'date_label' => $log->created_at ? $log->created_at->translatedFormat('j M Y') : '-',
                            'filename' => $fileLabel ?: 'spreadsheet.csv',
                            'rows' => $rowsCount,
                        ];
                    });
            }
        } catch (\Throwable) {
        }

        return view('admin.import-export.index', [
            'selectedYear' => $selectedYear,
            'availableYears' => $availableYears,
            'importHistories' => $importHistories,
            'uploadedOrdersCount' => count($this->findUploadedOrderIds()),
            'uploadedExpensesCount' => count($this->findUploadedExpenseIds()),
            'totalOrdersCount' => Order::count(),
            'totalExpensesCount' => Schema::hasTable('expenses') ? Expense::count() : 0,
        ]);
    }

    /**
     * Endpoint polling notifikasi pesanan baru pada header admin.
     */
    public function pollNewOrders(): JsonResponse
    {
        $newCount = Order::where('status', 'menunggu_konfirmasi')->count();
        $latest = Order::where('status', 'menunggu_konfirmasi')->latest('id')->first();

        return response()->json([
            'new_count' => $newCount,
            'latest_order' => $latest ? [
                'order_number' => $latest->order_number,
                'customer_name' => $latest->customer_name,
                'quantity' => $latest->quantity,
                'total' => number_format($latest->total, 0, ',', '.'),
            ] : null,
        ]);
    }

    /**
     * Mengunduh file template CSV untuk fitur Impor Spreadsheet pada Dashboard.
     */
    public function downloadImportTemplate(Request $request): StreamedResponse
    {
        $type = (string) $request->query('type', 'sales');

        if ($type === 'expenses' || $type === 'pengeluaran') {
            $filename = 'template-impor-pengeluaran-toya.csv';

            return response()->streamDownload(function () {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");

                fputcsv($out, [
                    'Tanggal (YYYY-MM-DD)',
                    'Kategori Pengeluaran',
                    'Keterangan / Keperluan',
                    'Nominal Pengeluaran (Rp)',
                    'Metode Bayar (tunai/transfer)',
                ]);

                fputcsv($out, [
                    now()->toDateString(),
                    'Isi ulang tangki',
                    'Biaya isi tangki dari mata air 5000L',
                    '170000',
                    'tunai',
                ]);

                fputcsv($out, [
                    now()->toDateString(),
                    'Upah dan antar',
                    'Bensin motor roda 3 & uang makan kurir',
                    '105000',
                    'tunai',
                ]);

                fputcsv($out, [
                    now()->toDateString(),
                    'Bahan dan kemasan',
                    'Beli tutup galon 500 pcs & segel',
                    '190000',
                    'tunai',
                ]);

                fputcsv($out, [
                    now()->toDateString(),
                    'Perawatan alat',
                    'Ganti filter sedimen 5 mikron & kuras toren',
                    '100000',
                    'transfer',
                ]);

                fputcsv($out, [
                    now()->toDateString(),
                    'Lainnya',
                    'Token listrik PLN & pulsa operasional',
                    '45000',
                    'tunai',
                ]);

                fclose($out);
            }, $filename, [
                'Content-Type' => 'text/csv; charset=UTF-8',
            ]);
        }

        if ($type === 'cashflow' || $type === 'arus_kas') {
            $filename = 'template-impor-arus-kas-toya.csv';

            return response()->streamDownload(function () {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");

                fputcsv($out, [
                    'Tanggal (YYYY-MM-DD)',
                    'Jenis Transaksi (Pemasukan/Pengeluaran)',
                    'Kategori / Produk',
                    'Keterangan / Pelanggan',
                    'Pemasukan (Rp)',
                    'Pengeluaran (Rp)',
                    'Metode Bayar',
                ]);

                fputcsv($out, [
                    now()->toDateString(),
                    'Pemasukan',
                    'Isi Ulang Air Galon',
                    'Bu Rina (3 galon)',
                    '21000',
                    '0',
                    'tunai',
                ]);

                fputcsv($out, [
                    now()->toDateString(),
                    'Pengeluaran',
                    'Upah dan antar',
                    'Bensin motor roda 3',
                    '0',
                    '25000',
                    'tunai',
                ]);

                fputcsv($out, [
                    now()->toDateString(),
                    'Pemasukan',
                    'Isi Ulang Air Galon',
                    'Pak Dede (2 galon)',
                    '14000',
                    '0',
                    'tunai',
                ]);

                fputcsv($out, [
                    now()->toDateString(),
                    'Pengeluaran',
                    'Bahan dan kemasan',
                    'Beli segel galon 1 pak',
                    '0',
                    '35000',
                    'tunai',
                ]);

                fclose($out);
            }, $filename, [
                'Content-Type' => 'text/csv; charset=UTF-8',
            ]);
        }

        $filename = 'template-impor-penjualan-toya.csv';

        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'Tanggal (YYYY-MM-DD)',
                'Nama Pelanggan',
                'No WA',
                'Isi Ulang (Galon)',
                'Beli Kemasan (Galon)',
                'Ongkos Kirim',
                'Metode Bayar (cod/tunai/transfer/qris)',
                'Status Bayar (lunas/belum_dibayar)',
                'Sumber (whatsapp/langsung/website)',
                'Catatan',
            ]);

            fputcsv($out, [
                now()->toDateString(),
                'Bu Rina',
                '081234567890',
                '3',
                '0',
                '2000',
                'cod',
                'lunas',
                'whatsapp',
                'Langganan rutin',
            ]);

            fputcsv($out, [
                now()->toDateString(),
                'Pak Dede',
                '081398765432',
                '2',
                '1',
                '0',
                'tunai',
                'lunas',
                'langsung',
                'Ambil sendiri di depot',
            ]);

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Mempratinjau isi file spreadsheet (.csv, .txt, .xlsx) sebelum dikonfirmasi impor.
     */
    public function previewImportSpreadsheet(Request $request): JsonResponse
    {
        $request->validate([
            'spreadsheet_file' => ['required', 'file', 'max:4096'],
        ], [
            'spreadsheet_file.required' => 'Pilih file spreadsheet (.csv atau .xlsx) terlebih dahulu.',
        ]);

        $file = $request->file('spreadsheet_file');
        $ext = strtolower((string) $file->getClientOriginalExtension());
        if (! in_array($ext, ['csv', 'txt', 'xlsx'], true)) {
            return response()->json([
                'ok' => false,
                'message' => 'Format file harus berupa .csv, .txt, atau .xlsx (Excel).',
            ], 422);
        }

        $importType = (string) $request->input('import_type', 'auto');
        $parsed = SpreadsheetReportImporter::parseFile(
            (string) $file->getRealPath(),
            $file->getClientOriginalName() ?: 'spreadsheet.csv',
            $importType
        );

        if (empty($parsed['rows'])) {
            $firstWarn = $parsed['warnings'][0] ?? 'Tidak ditemukan baris transaksi yang valid pada file ini.';

            return response()->json([
                'ok' => false,
                'message' => $firstWarn,
                'warnings' => $parsed['warnings'],
            ], 422);
        }

        $previewRows = array_map(function (array $row): array {
            $kindLabel = match ($row['kind']) {
                'expense' => 'Pengeluaran',
                'customer' => 'Pelanggan',
                default => 'Pemasukan',
            };

            return [
                'date' => $row['date_str'],
                'kind' => $row['kind'],
                'kind_label' => $kindLabel,
                'customer' => $row['customer_or_desc'],
                'order_number' => $row['order_number'] ?? '',
                'isi' => (int) $row['qty_isi_ulang'],
                'baru' => (int) $row['qty_galon_baru'],
                'total' => (int) $row['total'],
                'method' => $row['pay_label'],
                'status' => $row['status_label'],
            ];
        }, array_slice($parsed['rows'], 0, 10));

        return response()->json([
            'ok' => true,
            'filename' => $file->getClientOriginalName() ?: 'spreadsheet.csv',
            'format_label' => $parsed['format_label'],
            'columns_summary' => $parsed['columns_summary'],
            'valid_rows' => count($parsed['rows']),
            'skipped_rows' => $parsed['skipped_rows'],
            'income_count' => $parsed['income_count'],
            'expense_count' => $parsed['expense_count'],
            'customer_count' => (int) ($parsed['customer_count'] ?? 0),
            'estimated_income' => $parsed['estimated_income'],
            'estimated_expense' => $parsed['estimated_expense'],
            'total_gallons' => $parsed['total_gallons'],
            'warnings' => $parsed['warnings'],
            'preview' => $previewRows,
        ]);
    }

    /**
     * Mengimpor transaksi penjualan dan/atau pengeluaran dari spreadsheet ke database agar tampil di Dashboard & Laporan.
     */
    public function importSpreadsheet(Request $request): RedirectResponse
    {
        $request->validate([
            'spreadsheet_file' => ['required', 'file', 'max:4096'],
        ], [
            'spreadsheet_file.required' => 'Pilih file spreadsheet terlebih dahulu.',
        ]);

        $file = $request->file('spreadsheet_file');
        $ext = strtolower((string) $file->getClientOriginalExtension());
        if (! in_array($ext, ['csv', 'txt', 'xlsx'], true)) {
            return back()->with('error', 'Format file harus berupa .csv, .txt, atau .xlsx (Excel).');
        }

        $path = $file->getRealPath();
        if (! $path || ! is_readable($path)) {
            return back()->with('error', 'File spreadsheet tidak dapat dibaca.');
        }

        $originalFilename = $file->getClientOriginalName() ?: 'spreadsheet.csv';
        $importType = (string) $request->input('import_type', 'auto');
        $parsed = SpreadsheetReportImporter::parseFile($path, $originalFilename, $importType);

        if (empty($parsed['rows'])) {
            $hint = $parsed['warnings'][0] ?? 'Format kolom CSV/Excel tidak memiliki baris transaksi yang valid.';

            return back()->with('error', 'Impor dibatalkan: '.$hint);
        }

        $priceIsiUlang = Order::currentPriceIsiUlang();
        $priceGalonBaru = Order::currentPriceGalonBaru();
        $adminName = Auth::user()?->name ?? 'Admin';

        $candidateOrderNums = array_values(array_filter(array_column($parsed['rows'], 'order_number')));
        $existingOrderNums = ! empty($candidateOrderNums)
            ? Order::whereIn('order_number', $candidateOrderNums)->pluck('order_number')->flip()->all()
            : [];

        $candidateInvoiceNums = array_values(array_filter(array_column($parsed['rows'], 'invoice_number')));
        $existingInvoiceNums = ! empty($candidateInvoiceNums)
            ? Order::whereIn('invoice_number', $candidateInvoiceNums)->pluck('invoice_number')->flip()->all()
            : [];

        $importedOrders = 0;
        $importedExpenses = 0;
        $importedCustomers = 0;
        $createdCustomersCount = 0;
        $existingCustomersCount = 0;
        $createdOrderIds = [];
        $createdExpenseIds = [];
        $createdCustomerIds = [];

        DB::beginTransaction();
        try {
            $hasCustomersTable = Schema::hasTable('customers');
            $hasCustomerIdCol = Schema::hasColumn('orders', 'customer_id');
            $hasOrderItemsTable = Schema::hasTable('order_items');
            $hasStatusHistoryTable = Schema::hasTable('order_status_histories');
            $hasExpensesTable = Schema::hasTable('expenses');
            $hasOrderImportedCol = Schema::hasColumn('orders', 'is_imported');
            $hasExpenseImportedCol = $hasExpensesTable && Schema::hasColumn('expenses', 'is_imported');
            $hasOrderBatchCol = Schema::hasColumn('orders', 'import_batch_id');
            $hasExpenseBatchCol = $hasExpensesTable && Schema::hasColumn('expenses', 'import_batch_id');
            $hasCustomerBatchCol = $hasCustomersTable && Schema::hasColumn('customers', 'import_batch_id');

            foreach ($parsed['rows'] as $row) {
                if ($row['kind'] === 'customer') {
                    if ($hasCustomersTable) {
                        $normalizedPhone = (string) $row['customer_phone'];
                        $hasRealPhone = $normalizedPhone !== '' && $normalizedPhone !== '6280000000000';
                        $synced = $this->upsertCustomerFromImportRow($row, $normalizedPhone, $hasRealPhone, false, $hasCustomerIdCol);
                        if ($synced['created'] && $synced['customer_id'] !== null) {
                            $createdCustomerIds[] = $synced['customer_id'];
                            $createdCustomersCount++;
                        } elseif ($synced['customer_id'] !== null) {
                            $existingCustomersCount++;
                        }
                        if ($synced['customer_id'] !== null) {
                            $importedCustomers++;
                        }
                    }

                    continue;
                }

                if ($row['kind'] === 'expense') {
                    if ($hasExpensesTable) {
                        $expensePayload = [
                            'category' => $row['category'],
                            'amount' => (int) $row['amount'],
                            'expense_date' => $row['date_str'],
                            'description' => Str::limit((string) $row['description'], 250, ''),
                            'created_by' => $adminName,
                        ];
                        if ($hasExpenseImportedCol) {
                            $expensePayload['is_imported'] = true;
                        }
                        if (Schema::hasColumn('expenses', 'payment_method') && ! empty($row['payment_method'])) {
                            $expensePayload['payment_method'] = $row['payment_method'];
                        }
                        $createdExpense = Expense::create($expensePayload);
                        $createdExpenseIds[] = (int) $createdExpense->id;
                        $importedExpenses++;
                    }

                    continue;
                }

                /** @var Carbon $orderDate */
                $orderDate = $row['date'];
                $orderNumber = $this->resolveUniqueOrderNumber((string) ($row['order_number'] ?? ''), $orderDate, $existingOrderNums);
                $invoiceNumber = $this->resolveUniqueInvoiceNumber((string) ($row['invoice_number'] ?? ''), $existingInvoiceNums);

                $normalizedPhone = (string) $row['customer_phone'];
                $hasRealPhone = $normalizedPhone !== '' && $normalizedPhone !== '6280000000000';
                $rowCustomerCode = Str::upper(trim((string) ($row['customer_code'] ?? '')));
                $rowCustomerName = Str::limit(trim((string) ($row['customer_name'] ?? '')), 100, '');
                $customerId = null;

                if ($hasCustomersTable && ($hasRealPhone || $rowCustomerCode !== '' || $rowCustomerName !== '')) {
                    $synced = $this->upsertCustomerFromImportRow($row, $normalizedPhone, $hasRealPhone, true, $hasCustomerIdCol);
                    $customerId = $synced['customer_id'];
                    if ($synced['created'] && $customerId !== null) {
                        $createdCustomerIds[] = $customerId;
                    }
                }

                $isFreeOrder = ($row['product_type'] === 'free')
                    || (! empty($row['is_free']))
                    || ((int) $row['total'] === 0 && (int) $row['unit_price'] === 0)
                    || in_array(strtolower((string) $row['payment_method']), ['free', 'gratis'], true)
                    || str_contains(strtolower((string) $row['notes']), 'free');

                $orderPayload = [
                    'order_number' => $orderNumber,
                    'customer_name' => $rowCustomerName !== '' ? $rowCustomerName : ($rowCustomerCode !== '' ? $rowCustomerCode : 'Pelanggan'),
                    'customer_phone' => $normalizedPhone,
                    'service_area' => $row['service_area'],
                    'address' => $row['address'],
                    'courier_name' => ! empty($row['courier_name']) ? $row['courier_name'] : ($row['delivery_method'] === 'diantar' ? 'Eko' : null),
                    'notes' => $row['notes'] !== '' ? $row['notes'] : ($isFreeOrder ? 'Free' : 'Impor spreadsheet oleh '.$adminName),
                    'product_type' => $row['product_type'],
                    'qty_isi_ulang' => (int) $row['qty_isi_ulang'],
                    'qty_galon_baru' => (int) $row['qty_galon_baru'],
                    'quantity' => (int) $row['total_qty'],
                    'unit_price' => (int) $row['unit_price'],
                    'shipping_cost' => (int) $row['shipping_cost'],
                    'total' => (int) $row['total'],
                    'delivery_method' => $row['delivery_method'],
                    'delivery_date' => $orderDate->toDateString(),
                    'payment_method' => $row['payment_method'],
                    'status' => $row['order_status'],
                    'payment_status' => $row['payment_status'],
                    'paid_amount' => $isFreeOrder
                        ? 0
                        : ($row['payment_status'] === 'lunas'
                            ? (int) $row['total']
                            : ($row['payment_status'] === 'sebagian' ? (int) floor(((int) $row['total']) / 2) : 0)),
                    'paid_at' => ($row['payment_status'] === 'lunas' || $isFreeOrder) ? $orderDate : null,
                    'is_manual' => true,
                    'order_source' => $row['order_source'],
                ];

                if ($hasOrderImportedCol) {
                    $orderPayload['is_imported'] = true;
                }

                if ($hasCustomerIdCol && $customerId !== null) {
                    $orderPayload['customer_id'] = $customerId;
                }
                if ($invoiceNumber !== null) {
                    $orderPayload['invoice_number'] = $invoiceNumber;
                    $orderPayload['invoice_date'] = $orderDate->toDateString();
                    $orderPayload['cashier_name'] = $adminName;
                }

                $order = Order::create($orderPayload);

                if ($invoiceNumber === null && ($row['order_status'] === 'selesai' || $row['payment_status'] === 'lunas')) {
                    $generated = $order->generateInvoiceNumber($adminName);
                    $existingInvoiceNums[$generated] = true;
                    Order::where('id', $order->id)->update(['invoice_date' => $orderDate->toDateString()]);
                }

                // Set created_at & updated_at sesuai tanggal transaksi agar masuk ke bulan yang tepat di Dashboard & Laporan
                Order::where('id', $order->id)->update([
                    'created_at' => $orderDate,
                    'updated_at' => $orderDate,
                ]);

                if ($hasOrderItemsTable) {
                    $qtyIsi = (int) $row['qty_isi_ulang'];
                    $qtyBaru = (int) $row['qty_galon_baru'];
                    $productSubtotal = max(0, (int) $row['total'] - (int) $row['shipping_cost']);
                    $rowProdCode = (string) ($row['product_code'] ?? '');
                    $rowProdName = (string) ($row['product_name'] ?? '');

                    if ($isFreeOrder || strtolower($rowProdCode) === 'free') {
                        OrderItem::create([
                            'order_id' => $order->id,
                            'product_code' => 'free',
                            'product_name' => $rowProdName !== '' ? $rowProdName : 'Air Isi Ulang (Free)',
                            'quantity' => max(1, $qtyIsi ?: ($qtyBaru ?: (int) $row['total_qty'])),
                            'unit_price' => 0,
                            'subtotal' => 0,
                        ]);
                    } elseif ($qtyIsi > 0) {
                        $itemUnit = $qtyBaru === 0 ? (int) $row['unit_price'] : $priceIsiUlang;
                        $itemSub = $qtyBaru === 0 ? $productSubtotal : ($qtyIsi * $itemUnit);
                        $useMatched = $qtyBaru === 0 && $rowProdCode !== '' && ! str_starts_with($rowProdCode, 'TY-2');
                        OrderItem::create([
                            'order_id' => $order->id,
                            'product_code' => $useMatched ? $rowProdCode : 'isi_ulang',
                            'product_name' => $useMatched && $rowProdName !== '' ? $rowProdName : 'Isi Ulang Air Galon',
                            'quantity' => $qtyIsi,
                            'unit_price' => $itemUnit,
                            'subtotal' => $itemSub,
                        ]);
                    }
                    if ($qtyBaru > 0) {
                        $itemUnit = $qtyIsi === 0 ? (int) $row['unit_price'] : $priceGalonBaru;
                        $itemSub = $qtyIsi === 0 ? $productSubtotal : ($qtyBaru * $itemUnit);
                        $useMatched = $qtyIsi === 0 && $rowProdCode !== '' && str_starts_with($rowProdCode, 'TY-2');
                        OrderItem::create([
                            'order_id' => $order->id,
                            'product_code' => $useMatched ? $rowProdCode : 'galon_baru',
                            'product_name' => $useMatched && $rowProdName !== '' ? $rowProdName : 'Beli Kemasan Galon',
                            'quantity' => $qtyBaru,
                            'unit_price' => $itemUnit,
                            'subtotal' => $itemSub,
                        ]);
                    }
                }

                if ($hasStatusHistoryTable) {
                    OrderStatusHistory::create([
                        'order_id' => $order->id,
                        'status' => $row['order_status'],
                        'note' => 'Diimpor via Spreadsheet oleh '.$adminName,
                        'changed_by' => $adminName,
                    ]);
                }

                $importedOrders++;
                $createdOrderIds[] = (int) $order->id;
            }

            $totalImported = $importedOrders + $importedExpenses + $importedCustomers;
            $skippedCount = (int) $parsed['skipped_rows'];
            $importBatchId = null;

            if (Schema::hasTable('activity_logs')) {
                $user = Auth::user();
                $batchLog = ActivityLog::create([
                    'user_id' => $user?->id,
                    'user_name' => $user?->name ?? $adminName,
                    'user_role' => $user?->role ?? 'system',
                    'module' => 'pesanan',
                    'action' => 'Impor Spreadsheet Penjualan',
                    'target_ref' => Str::limit($originalFilename, 95, ''),
                    'description' => "Berhasil mengimpor {$totalImported} transaksi dari {$originalFilename} ({$importedOrders} penjualan, {$importedExpenses} pengeluaran, {$importedCustomers} data pelanggan; dilewati: {$skippedCount} baris).",
                    'ip_address' => $request->ip(),
                ]);
                $importBatchId = (int) $batchLog->id;
            }

            if ($importBatchId !== null) {
                if ($hasOrderBatchCol && ! empty($createdOrderIds)) {
                    foreach (array_chunk($createdOrderIds, 500) as $chunk) {
                        Order::whereIn('id', $chunk)->update(['import_batch_id' => $importBatchId]);
                    }
                }
                if ($hasExpenseBatchCol && ! empty($createdExpenseIds)) {
                    foreach (array_chunk($createdExpenseIds, 500) as $chunk) {
                        Expense::whereIn('id', $chunk)->update(['import_batch_id' => $importBatchId]);
                    }
                }
                if ($hasCustomerBatchCol && ! empty($createdCustomerIds)) {
                    foreach (array_chunk(array_values(array_unique($createdCustomerIds)), 500) as $chunk) {
                        Customer::whereIn('id', $chunk)->whereNull('import_batch_id')->update(['import_batch_id' => $importBatchId]);
                    }
                }
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()->with('error', 'Terjadi kesalahan saat mengimpor spreadsheet: '.$e->getMessage());
        }

        $primaryYear = (int) $parsed['primary_year'];

        $parts = [];
        if ($importedOrders > 0) {
            $parts[] = "{$importedOrders} transaksi penjualan";
        }
        if ($importedExpenses > 0) {
            $parts[] = "{$importedExpenses} catatan pengeluaran";
        }
        if ($importedCustomers > 0) {
            if ($createdCustomersCount > 0 && $existingCustomersCount > 0) {
                $parts[] = "{$createdCustomersCount} pelanggan baru ({$existingCustomersCount} pelanggan sudah ada, tidak diduplikasi)";
            } elseif ($createdCustomersCount > 0) {
                $parts[] = "{$createdCustomersCount} pelanggan baru";
            } else {
                $parts[] = "{$existingCustomersCount} pelanggan diperbarui (tidak ada pelanggan baru yang diduplikasi)";
            }
        }
        $summaryText = ! empty($parts) ? implode(' dan ', $parts) : "{$totalImported} data";
        $skippedText = $skippedCount > 0 ? " ({$skippedCount} baris tidak valid dilewati)" : '';

        $redirect = redirect()
            ->route('admin.import-export.index', ['year' => $primaryYear])
            ->with('success', "Berhasil mengimpor {$summaryText} ke database TOYA+{$skippedText}.");

        if ($importedExpenses > 0 && $importedOrders === 0) {
            $redirect->with('imported_expense_url', route('admin.expenses.index', ['year' => $primaryYear]));
        } else {
            $redirect->with('imported_report_url', route('admin.reports.index', ['year' => $primaryYear]));
        }

        return $redirect;
    }

    /**
     * Menghapus data transaksi hasil upload spreadsheet (atau seluruh data transaksi bila dipilih).
     */
    public function resetData(Request $request): RedirectResponse
    {
        $scope = (string) $request->input('scope', 'imported');
        if (! in_array($scope, ['imported', 'all'], true)) {
            $scope = 'imported';
        }

        $deletedOrders = 0;
        $deletedExpenses = 0;
        $deletedCustomers = 0;
        $deletedHistoryCount = 0;

        DB::beginTransaction();
        try {
            $hasCustomersTable = Schema::hasTable('customers');
            $hasOrderItemsTable = Schema::hasTable('order_items');
            $hasStatusHistoryTable = Schema::hasTable('order_status_histories');
            $hasGallonLoansTable = Schema::hasTable('gallon_loans');
            $hasStockLogsTable = Schema::hasTable('stock_logs');
            $hasExpensesTable = Schema::hasTable('expenses');
            $hasActivityLogsTable = Schema::hasTable('activity_logs');

            if ($scope === 'all') {
                $deletedOrders = Order::count();
                $deletedExpenses = $hasExpensesTable ? Expense::count() : 0;
                $deletedCustomers = $hasCustomersTable ? Customer::count() : 0;

                if ($hasOrderItemsTable) {
                    OrderItem::query()->delete();
                }
                if ($hasStatusHistoryTable) {
                    OrderStatusHistory::query()->delete();
                }
                if ($hasGallonLoansTable) {
                    GallonLoan::query()->delete();
                }
                if ($hasStockLogsTable) {
                    StockLog::whereNotNull('order_id')->delete();
                }
                Order::query()->delete();
                if ($hasExpensesTable) {
                    Expense::query()->delete();
                }
                if ($hasCustomersTable) {
                    Customer::query()->delete();
                    Setting::setValue('customers_backfilled_v1', '0', 'system');
                }
            } else {
                $uploadedOrderIds = $this->findUploadedOrderIds();
                $uploadedExpenseIds = $this->findUploadedExpenseIds();

                $deletedPhoneCounts = [];
                if (! empty($uploadedOrderIds)) {
                    $deletedPhoneCounts = Order::whereIn('id', $uploadedOrderIds)
                        ->whereNotNull('customer_phone')
                        ->selectRaw('customer_phone, COUNT(*) as cnt')
                        ->groupBy('customer_phone')
                        ->pluck('cnt', 'customer_phone')
                        ->toArray();

                    if ($hasOrderItemsTable) {
                        OrderItem::whereIn('order_id', $uploadedOrderIds)->delete();
                    }
                    if ($hasStatusHistoryTable) {
                        OrderStatusHistory::whereIn('order_id', $uploadedOrderIds)->delete();
                    }
                    if ($hasGallonLoansTable) {
                        GallonLoan::whereIn('order_id', $uploadedOrderIds)->delete();
                    }
                    if ($hasStockLogsTable) {
                        StockLog::whereIn('order_id', $uploadedOrderIds)->delete();
                    }

                    $deletedOrders = Order::whereIn('id', $uploadedOrderIds)->delete();
                }

                if ($hasExpensesTable && ! empty($uploadedExpenseIds)) {
                    $deletedExpenses = Expense::whereIn('id', $uploadedExpenseIds)->delete();
                }

                if ($hasCustomersTable && ! empty($deletedPhoneCounts)) {
                    foreach ($deletedPhoneCounts as $phone => $delCnt) {
                        $customer = Customer::where('phone', $phone)->first();
                        if (! $customer) {
                            continue;
                        }

                        $remainingStats = Order::where('customer_phone', $phone)
                            ->selectRaw("COUNT(*) as cnt, COALESCE(SUM(CASE WHEN status != 'dibatalkan' THEN total ELSE 0 END), 0) as spent")
                            ->first();
                        $remCount = (int) ($remainingStats?->cnt ?? 0);
                        $remSpent = (int) ($remainingStats?->spent ?? 0);

                        if ($remCount === 0 && (int) $customer->total_orders <= (int) $delCnt && trim((string) $customer->special_notes) === '') {
                            $customer->delete();
                            $deletedCustomers++;
                        } else {
                            $customer->update([
                                'total_orders' => $remCount,
                                'total_spent' => $remSpent,
                            ]);
                        }
                    }
                }
            }

            if ($hasActivityLogsTable) {
                $deletedHistoryCount = ActivityLog::where('action', 'Impor Spreadsheet Penjualan')->delete();
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()->with('error', 'Gagal mereset data: '.$e->getMessage());
        }

        $adminName = Auth::user()?->name ?? 'Admin';
        $scopeLabel = $scope === 'all' ? 'Semua data transaksi & pelanggan' : 'Data hasil upload/impor spreadsheet';

        ActivityLog::record(
            'pesanan',
            'Reset Data Dashboard',
            "{$adminName} menjalankan reset ({$scopeLabel}): {$deletedOrders} pesanan, {$deletedExpenses} pengeluaran, {$deletedCustomers} pelanggan, dan {$deletedHistoryCount} riwayat impor dihapus."
        );

        if ($deletedOrders === 0 && $deletedExpenses === 0 && $deletedCustomers === 0 && $deletedHistoryCount === 0) {
            return redirect()
                ->route('admin.import-export.index')
                ->with('success', 'Tidak ada data upload yang perlu dihapus. Dashboard & Laporan sudah bersih.');
        }

        return redirect()
            ->route('admin.import-export.index')
            ->with(
                'success',
                "Reset berhasil ({$scopeLabel}): {$deletedOrders} pesanan, {$deletedExpenses} pengeluaran, {$deletedCustomers} pelanggan, dan {$deletedHistoryCount} riwayat impor telah dihapus."
            );
    }

    /**
     * Menghapus satu batch/file spreadsheet tertentu dari riwayat impor beserta data transaksinya.
     */
    public function destroyImportBatch(ActivityLog $activityLog): RedirectResponse
    {
        if ($activityLog->action !== 'Impor Spreadsheet Penjualan') {
            return redirect()
                ->route('admin.import-export.index')
                ->with('error', 'Riwayat impor tidak valid atau sudah dihapus sebelumnya.');
        }

        $fileLabel = (string) ($activityLog->target_ref ?: 'spreadsheet');
        [$batchOrderIds, $batchExpenseIds] = $this->findBatchOrderAndExpenseIds($activityLog);

        $deletedOrders = 0;
        $deletedExpenses = 0;
        $deletedCustomers = 0;

        DB::beginTransaction();
        try {
            $hasCustomersTable = Schema::hasTable('customers');
            $hasCustomerIdCol = Schema::hasColumn('orders', 'customer_id');
            $hasOrderItemsTable = Schema::hasTable('order_items');
            $hasStatusHistoryTable = Schema::hasTable('order_status_histories');
            $hasGallonLoansTable = Schema::hasTable('gallon_loans');
            $hasStockLogsTable = Schema::hasTable('stock_logs');
            $hasExpensesTable = Schema::hasTable('expenses');

            $affectedCustomerCounts = [];
            $affectedUnlinkedPhones = [];

            if (! empty($batchOrderIds)) {
                if ($hasCustomerIdCol) {
                    $affectedCustomerCounts = Order::whereIn('id', $batchOrderIds)
                        ->whereNotNull('customer_id')
                        ->selectRaw('customer_id, COUNT(*) as cnt')
                        ->groupBy('customer_id')
                        ->pluck('cnt', 'customer_id')
                        ->toArray();
                }

                $affectedUnlinkedPhones = Order::whereIn('id', $batchOrderIds)
                    ->when($hasCustomerIdCol, fn ($q) => $q->whereNull('customer_id'))
                    ->whereNotNull('customer_phone')
                    ->selectRaw('customer_phone, COUNT(*) as cnt')
                    ->groupBy('customer_phone')
                    ->pluck('cnt', 'customer_phone')
                    ->toArray();

                foreach (array_chunk($batchOrderIds, 500) as $chunk) {
                    if ($hasOrderItemsTable) {
                        OrderItem::whereIn('order_id', $chunk)->delete();
                    }
                    if ($hasStatusHistoryTable) {
                        OrderStatusHistory::whereIn('order_id', $chunk)->delete();
                    }
                    if ($hasGallonLoansTable) {
                        GallonLoan::whereIn('order_id', $chunk)->delete();
                    }
                    if ($hasStockLogsTable) {
                        StockLog::whereIn('order_id', $chunk)->delete();
                    }

                    $deletedOrders += Order::whereIn('id', $chunk)->delete();
                }
            }

            if ($hasExpensesTable && ! empty($batchExpenseIds)) {
                foreach (array_chunk($batchExpenseIds, 500) as $chunk) {
                    $deletedExpenses += Expense::whereIn('id', $chunk)->delete();
                }
            }

            if ($hasCustomersTable) {
                $affectedCustomers = collect();
                if (! empty($affectedCustomerCounts)) {
                    $affectedCustomers = Customer::whereIn('id', array_keys($affectedCustomerCounts))->get();
                }
                if (! empty($affectedUnlinkedPhones)) {
                    $byPhone = Customer::whereIn('phone', array_keys($affectedUnlinkedPhones))->get();
                    $affectedCustomers = $affectedCustomers->merge($byPhone)->unique('id');
                }

                foreach ($affectedCustomers as $customer) {
                    $delCnt = (int) ($affectedCustomerCounts[$customer->id] ?? ($affectedUnlinkedPhones[$customer->phone] ?? 0));

                    $remainingStats = Order::where(function ($q) use ($customer, $hasCustomerIdCol): void {
                        if ($hasCustomerIdCol) {
                            $q->where('customer_id', $customer->id);
                            if ($customer->hasRealPhone()) {
                                $q->orWhere(function ($q2) use ($customer): void {
                                    $q2->whereNull('customer_id')
                                        ->where('customer_phone', $customer->phone);
                                });
                            }
                        } elseif ($customer->hasRealPhone()) {
                            $q->where('customer_phone', $customer->phone);
                        } else {
                            $q->whereRaw('1 = 0');
                        }
                    })
                        ->selectRaw("COUNT(*) as cnt, COALESCE(SUM(CASE WHEN status != 'dibatalkan' THEN total ELSE 0 END), 0) as spent")
                        ->first();

                    $remCount = (int) ($remainingStats?->cnt ?? 0);
                    $remSpent = (int) ($remainingStats?->spent ?? 0);

                    if ($remCount === 0 && (int) $customer->total_orders <= $delCnt && trim((string) $customer->special_notes) === '') {
                        $customer->delete();
                        $deletedCustomers++;
                    } else {
                        $customer->update([
                            'total_orders' => $remCount,
                            'total_spent' => $remSpent,
                        ]);
                    }
                }

                if (Schema::hasColumn('customers', 'import_batch_id')) {
                    $batchOnlyCustomers = Customer::where('import_batch_id', (int) $activityLog->id)->get();
                    foreach ($batchOnlyCustomers as $batchCust) {
                        $hasOrders = Order::where('customer_id', $batchCust->id)->exists();
                        if (! $hasOrders && trim((string) $batchCust->special_notes) === '') {
                            $batchCust->delete();
                            $deletedCustomers++;
                        }
                    }
                }
            }

            $activityLog->delete();

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            return redirect()
                ->route('admin.import-export.index')
                ->with('error', 'Gagal menghapus riwayat impor '.$fileLabel.': '.$e->getMessage());
        }

        $adminName = Auth::user()?->name ?? 'Admin';
        ActivityLog::record(
            'pesanan',
            'Hapus Riwayat Impor',
            "{$adminName} menghapus data impor {$fileLabel}: {$deletedOrders} pesanan, {$deletedExpenses} pengeluaran, dan {$deletedCustomers} pelanggan dihapus.",
            $fileLabel
        );

        return redirect()
            ->route('admin.import-export.index')
            ->with(
                'success',
                "Data impor \"{$fileLabel}\" berhasil dihapus ({$deletedOrders} pesanan, {$deletedExpenses} pengeluaran, {$deletedCustomers} pelanggan dibersihkan)."
            );
    }

    /**
     * Mengumpulkan ID pesanan dan pengeluaran milik satu riwayat impor tertentu.
     *
     * @return array{0: array<int, int>, 1: array<int, int>}
     */
    private function findBatchOrderAndExpenseIds(ActivityLog $activityLog): array
    {
        $batchId = (int) $activityLog->id;
        $orderIds = [];
        $expenseIds = [];

        if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'import_batch_id')) {
            $orderIds = Order::where('import_batch_id', $batchId)->pluck('id')->map('intval')->all();
        }

        if (Schema::hasTable('expenses') && Schema::hasColumn('expenses', 'import_batch_id')) {
            $expenseIds = Expense::where('import_batch_id', $batchId)->pluck('id')->map('intval')->all();
        }

        // Fallback untuk riwayat lama yang belum memiliki import_batch_id
        if (empty($orderIds) && empty($expenseIds) && $activityLog->created_at) {
            $allLogs = ActivityLog::query()
                ->where('action', 'Impor Spreadsheet Penjualan')
                ->orderBy('created_at')
                ->orderBy('id')
                ->get(['id', 'created_at']);

            $logWindows = $allLogs
                ->filter(fn ($log): bool => ! empty($log->created_at))
                ->map(fn ($log): array => [
                    'id' => (int) $log->id,
                    'ts' => $log->created_at->getTimestamp(),
                ])
                ->values()
                ->all();

            if (Schema::hasTable('order_status_histories')) {
                $histories = OrderStatusHistory::query()
                    ->where('note', 'like', 'Diimpor via Spreadsheet%')
                    ->when(Schema::hasColumn('orders', 'import_batch_id'), function ($q): void {
                        $q->whereIn('order_id', Order::whereNull('import_batch_id')->select('id'));
                    })
                    ->get(['order_id', 'created_at']);

                foreach ($histories as $hist) {
                    if (! $hist->created_at) {
                        continue;
                    }
                    $histTs = $hist->created_at->getTimestamp();
                    $bestLogId = null;
                    $bestDiff = PHP_INT_MAX;
                    foreach ($logWindows as $lw) {
                        $diff = abs($lw['ts'] - $histTs);
                        if ($diff <= 300 && $diff < $bestDiff) {
                            $bestDiff = $diff;
                            $bestLogId = $lw['id'];
                        }
                    }
                    if ($bestLogId === $batchId) {
                        $orderIds[] = (int) $hist->order_id;
                    }
                }
                $orderIds = array_values(array_unique($orderIds));
            }

            if (Schema::hasTable('expenses') && Schema::hasColumn('expenses', 'is_imported')) {
                $expenses = Expense::query()
                    ->where('is_imported', true)
                    ->when(Schema::hasColumn('expenses', 'import_batch_id'), fn ($q) => $q->whereNull('import_batch_id'))
                    ->get(['id', 'created_at']);

                foreach ($expenses as $exp) {
                    if (! $exp->created_at) {
                        continue;
                    }
                    $expTs = $exp->created_at->getTimestamp();
                    $bestLogId = null;
                    $bestDiff = PHP_INT_MAX;
                    foreach ($logWindows as $lw) {
                        $diff = abs($lw['ts'] - $expTs);
                        if ($diff <= 300 && $diff < $bestDiff) {
                            $bestDiff = $diff;
                            $bestLogId = $lw['id'];
                        }
                    }
                    if ($bestLogId === $batchId) {
                        $expenseIds[] = (int) $exp->id;
                    }
                }
                $expenseIds = array_values(array_unique($expenseIds));
            }
        }

        return [$orderIds, $expenseIds];
    }

    /**
     * Mengumpulkan ID pesanan yang berasal dari unggahan/impor spreadsheet.
     *
     * @return array<int, int>
     */
    private function findUploadedOrderIds(): array
    {
        if (! Schema::hasTable('orders')) {
            return [];
        }

        $ids = [];
        try {
            $hasOrderImportedCol = Schema::hasColumn('orders', 'is_imported');
            $orderQuery = Order::query()->where(function ($q) use ($hasOrderImportedCol): void {
                if ($hasOrderImportedCol) {
                    $q->where('is_imported', true);
                    $q->orWhere('notes', 'like', '%Impor spreadsheet%')
                        ->orWhere('notes', 'like', '%Diimpor dari Spreadsheet%');
                } else {
                    $q->where('notes', 'like', '%Impor spreadsheet%')
                        ->orWhere('notes', 'like', '%Diimpor dari Spreadsheet%');
                }
            });
            $ids = $orderQuery->pluck('id')->all();

            if (Schema::hasTable('order_status_histories')) {
                $historyOrderIds = OrderStatusHistory::query()
                    ->where('note', 'like', 'Diimpor via Spreadsheet%')
                    ->pluck('order_id')
                    ->all();
                $ids = array_values(array_unique(array_merge($ids, $historyOrderIds)));
            }
        } catch (\Throwable) {
            return [];
        }

        return array_map('intval', $ids);
    }

    /**
     * Mengumpulkan ID pengeluaran yang berasal dari unggahan/impor spreadsheet.
     *
     * @return array<int, int>
     */
    private function findUploadedExpenseIds(): array
    {
        if (! Schema::hasTable('expenses')) {
            return [];
        }

        $ids = [];
        try {
            if (Schema::hasColumn('expenses', 'is_imported')) {
                $ids = Expense::where('is_imported', true)->pluck('id')->all();
            }

            if (Schema::hasTable('activity_logs')) {
                $importTimestamps = ActivityLog::where('action', 'Impor Spreadsheet Penjualan')
                    ->pluck('created_at')
                    ->filter();

                if ($importTimestamps->isNotEmpty()) {
                    $candidateExpenses = Expense::query()
                        ->when(Schema::hasColumn('expenses', 'is_imported'), fn ($q) => $q->where('is_imported', false))
                        ->get(['id', 'created_at']);

                    foreach ($candidateExpenses as $exp) {
                        if (! $exp->created_at) {
                            continue;
                        }
                        foreach ($importTimestamps as $logAt) {
                            if (abs($exp->created_at->getTimestamp() - $logAt->getTimestamp()) <= 5) {
                                $ids[] = $exp->id;
                                break;
                            }
                        }
                    }
                }
            }
        } catch (\Throwable) {
            return [];
        }

        return array_values(array_unique(array_map('intval', $ids)));
    }

    /**
     * Membuat atau memperbarui record Customer dari satu baris impor (baik Data Pelanggan maupun Penjualan).
     *
     * @param  array<string, mixed>  $row
     * @return array{customer_id: ?int, created: bool}
     */
    private function upsertCustomerFromImportRow(
        array $row,
        string $normalizedPhone,
        bool $hasRealPhone,
        bool $isOrderRow,
        bool $hasCustomerIdCol
    ): array {
        $hasCustomerCodeCol = Schema::hasColumn('customers', 'customer_code');
        $hasGenderCol = Schema::hasColumn('customers', 'gender');
        $rowCustomerCode = Str::upper(trim((string) ($row['customer_code'] ?? '')));
        $rowCustomerName = Str::limit(trim((string) ($row['customer_name'] ?? '')), 100, '');
        $rowGender = $row['gender'] ?? null;
        $rowAddress = trim((string) ($row['address'] ?? ''));
        if (in_array(strtolower($rowAddress), ['', '-', 'x', 'diimpor dari spreadsheet', 'ambil sendiri di depot'], true)) {
            $rowAddress = '';
        }

        $customer = null;
        $matchedCandidateIsSamePerson = false;

        if ($hasCustomerCodeCol && $rowCustomerCode !== '') {
            $candidate = Customer::where('customer_code', $rowCustomerCode)->first();
            if ($candidate) {
                $candName = trim((string) $candidate->name);
                $candIsPlaceholder = $candName === ''
                    || $candName === 'Pelanggan'
                    || (bool) preg_match('/^CU-\d+$/i', $candName);

                $incomingIsRealName = $rowCustomerName !== '' && ! preg_match('/^CU-\d+$/i', $rowCustomerName);

                $namesMatch = false;
                if ($incomingIsRealName && ! $candIsPlaceholder) {
                    $cleanCand = strtolower((string) preg_replace('/[^a-z0-9]/', '', $candName));
                    $cleanIncoming = strtolower((string) preg_replace('/[^a-z0-9]/', '', $rowCustomerName));
                    $namesMatch = ($cleanCand === $cleanIncoming)
                        || str_starts_with($cleanCand, $cleanIncoming)
                        || str_starts_with($cleanIncoming, $cleanCand);
                }

                $phonesMatch = $hasRealPhone && $candidate->hasRealPhone() && ($candidate->phone === $normalizedPhone);

                // Kandidat dianggap pelanggan yang sama hanya jika:
                // 1. Data yang ada di sistem masih berupa kode/placeholder saja (misal CU-10066 / Pelanggan), ATAU
                // 2. Namanya cocok/mirip, ATAU
                // 3. Nomor telepon riilnya sama.
                if ($candIsPlaceholder || $namesMatch || $phonesMatch) {
                    $customer = $candidate;
                    $matchedCandidateIsSamePerson = $namesMatch || $phonesMatch;
                } else {
                    // DUA PELANGGAN BERBEDA (Kode sama tapi nama riil dan nomor HP berbeda).
                    // Jangan timpa customer lama!
                    $customer = null;
                }
            }
        }

        if (! $customer && $hasRealPhone) {
            $customer = Customer::where('phone', $normalizedPhone)->first();
            if ($customer) {
                $matchedCandidateIsSamePerson = true;
            }
        }

        if (! $customer && $rowCustomerName !== '' && ! preg_match('/^CU-\d+$/i', $rowCustomerName)) {
            $customer = Customer::whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower(trim($rowCustomerName))])
                ->orderByRaw("CASE WHEN phone NOT LIKE 'WALKIN-%' THEN 0 ELSE 1 END")
                ->orderByDesc('total_orders')
                ->first();
            if ($customer) {
                $matchedCandidateIsSamePerson = true;
            }
        }

        $isNew = false;
        $previousCustomerName = null;

        if (! $customer) {
            $isNew = true;
            $customer = new Customer;
            $codeForPlaceholder = $rowCustomerCode !== '' ? $rowCustomerCode : null;
            $customer->phone = $hasRealPhone
                ? $normalizedPhone
                : Customer::makePlaceholderPhone($codeForPlaceholder);
            $customer->name = $rowCustomerName !== '' ? $rowCustomerName : ($rowCustomerCode !== '' ? $rowCustomerCode : 'Pelanggan');
        } else {
            $previousCustomerName = (string) $customer->name;
            $existingNameIsCodeOnly = trim($previousCustomerName) === ''
                || $previousCustomerName === 'Pelanggan'
                || (bool) preg_match('/^CU-\d+$/i', trim($previousCustomerName));
            $incomingIsRealName = $rowCustomerName !== '' && ! preg_match('/^CU-\d+$/i', $rowCustomerName);

            // JANGAN PERNAH menimpa nama pelanggan yang sudah riil dengan nama yang berbeda.
            // Hanya perbarui nama jika:
            // 1. Nama lama hanya berupa kode/placeholder (CU-xxx / Pelanggan), ATAU
            // 2. Baris impor adalah data master pelanggan DAN memang orang yang sama ($matchedCandidateIsSamePerson)
            if ($incomingIsRealName && ($existingNameIsCodeOnly || (! $isOrderRow && $matchedCandidateIsSamePerson))) {
                $customer->name = $rowCustomerName;
            } elseif ($rowCustomerName !== '' && trim($previousCustomerName) === '') {
                $customer->name = $rowCustomerName;
            }

            // Hanya perbarui telepon jika telepon lama belum riil ATAU memang orang yang sama pada master sheet
            if ($hasRealPhone && (! $customer->hasRealPhone() || (! $isOrderRow && $matchedCandidateIsSamePerson))) {
                $customer->phone = $normalizedPhone;
            }
        }

        if ($hasCustomerCodeCol && $rowCustomerCode !== '') {
            $codeTaken = Customer::where('customer_code', $rowCustomerCode)
                ->when($customer->exists, fn ($q) => $q->where('id', '!=', $customer->id))
                ->exists();
            if (! $codeTaken) {
                $customer->customer_code = $rowCustomerCode;
            } elseif (empty($customer->customer_code)) {
                // Kode sudah digunakan oleh pelanggan lain.
                // Berikan kode unik baru agar pelanggan baru ini tetap tersimpan mandiri tanpa menimpa pelanggan lama.
                $customer->customer_code = Customer::generateCustomerCode();
            }
        } elseif ($hasCustomerCodeCol && empty($customer->customer_code)) {
            $customer->customer_code = Customer::generateCustomerCode();
        }

        if ($hasGenderCol && ! empty($rowGender)) {
            $customer->gender = (string) $rowGender;
        }
        if ($rowAddress !== '') {
            $customer->address = $rowAddress;
        }
        if (! empty($row['service_area']) && empty($customer->service_area)) {
            $customer->service_area = $row['service_area'];
        }

        if ($isOrderRow) {
            $customer->total_orders = (int) $customer->total_orders + 1;
            if (($row['order_status'] ?? 'selesai') !== 'dibatalkan') {
                $customer->total_spent = (int) $customer->total_spent + (int) ($row['total'] ?? 0);
            }
        } else {
            $customer->total_orders = (int) ($customer->total_orders ?? 0);
            $customer->total_spent = (int) ($customer->total_spent ?? 0);
        }

        $customer->save();

        // Sinkronkan juga ke pesanan yang sudah terhubung dengan customer_id ini
        if ($hasCustomerIdCol && $customer->exists) {
            if ($previousCustomerName !== null && $previousCustomerName !== $customer->name) {
                Order::where('customer_id', $customer->id)
                    ->where('customer_name', $previousCustomerName)
                    ->update(['customer_name' => $customer->name]);
            } elseif (! $isOrderRow && ! preg_match('/^CU-\d+$/i', (string) $customer->name)) {
                Order::where('customer_id', $customer->id)
                    ->where('customer_name', 'like', 'CU-%')
                    ->update(['customer_name' => $customer->name]);
            }

            if ($hasRealPhone) {
                Order::where('customer_id', $customer->id)
                    ->where(function ($q): void {
                        $q->whereIn('customer_phone', ['', '6280000000000', '080000000000'])
                            ->orWhere('customer_phone', 'like', 'WALKIN-%');
                    })
                    ->update(['customer_phone' => $normalizedPhone]);
            }

            if ($rowAddress !== '') {
                $placeholderAddresses = ['', 'x', 'Diimpor dari Spreadsheet'];
                if (! $isOrderRow) {
                    $placeholderAddresses[] = 'Ambil sendiri di depot';
                }

                Order::where('customer_id', $customer->id)
                    ->where(function ($q) use ($placeholderAddresses): void {
                        $q->whereNull('address')
                            ->orWhereIn('address', $placeholderAddresses);
                    })
                    ->update(['address' => $rowAddress]);
            }
        }

        return [
            'customer_id' => (int) $customer->id,
            'created' => $isNew,
        ];
    }

    /**
     * Menghasilkan nomor order unik tanpa bentrok dengan data yang sudah ada.
     *
     * @param  array<string, mixed>  $usedNumbers
     */
    protected function resolveUniqueOrderNumber(string $candidate, Carbon $orderDate, array &$usedNumbers): string
    {
        $clean = Str::limit(trim($candidate), 60, '');
        if ($clean !== '' && ! isset($usedNumbers[$clean])) {
            $usedNumbers[$clean] = true;

            return $clean;
        }

        do {
            $generated = 'TY-'.$orderDate->format('Ymd').'-'.Str::upper(Str::random(6));
        } while (isset($usedNumbers[$generated]) || Order::where('order_number', $generated)->exists());

        $usedNumbers[$generated] = true;

        return $generated;
    }

    /**
     * Memvalidasi nomor nota impor agar tetap unik bila berasal dari file ekspor.
     *
     * @param  array<string, mixed>  $usedInvoices
     */
    protected function resolveUniqueInvoiceNumber(string $candidate, array &$usedInvoices): ?string
    {
        $clean = Str::limit(trim($candidate), 50, '');
        if ($clean === '' || isset($usedInvoices[$clean])) {
            return null;
        }

        $usedInvoices[$clean] = true;

        return $clean;
    }

    /**
     * Format angka rupiah ringkas bergaya analitik (mis. Rp 44,4 jt).
     */
    protected function formatCompactRupiah(int $amount): string
    {
        return ChartFormatter::compactRupiah($amount);
    }

    /**
     * Mengagregasi Top 5 pelanggan loyal berdasarkan identitas pelanggan yang konsisten.
     *
     * @return Collection<int, object>
     */
    protected function computeLoyalCustomers(?int $year, ?int $month): Collection
    {
        $orders = Order::query()
            ->whereNotIn('status', ['dibatalkan', 'menunggu_konfirmasi'])
            ->when($year !== null, fn ($q) => $q->whereYear('created_at', $year))
            ->when($month !== null, fn ($q) => $q->whereMonth('created_at', $month))
            ->get(['id', 'customer_id', 'customer_name', 'customer_phone', 'quantity', 'total']);

        $grouped = [];

        foreach ($orders as $order) {
            $rawPhone = trim((string) ($order->customer_phone ?? ''));
            $rawName = trim((string) ($order->customer_name ?? ''));
            $isPlaceholderPhone = in_array($rawPhone, ['6280000000000', '080000000000', ''], true)
                || str_starts_with(strtoupper($rawPhone), 'WALKIN-');

            if (! $order->customer_id && $isPlaceholderPhone && $rawName === '') {
                continue;
            }

            if ($order->customer_id) {
                $key = 'cid:'.$order->customer_id;
            } elseif (! $isPlaceholderPhone) {
                $key = 'ph:'.Order::normalizePhone($rawPhone);
            } else {
                $key = 'nm:'.mb_strtolower($rawName);
            }

            if (! isset($grouped[$key])) {
                $grouped[$key] = [
                    'customer_name' => $rawName !== '' ? $rawName : $rawPhone,
                    'customer_phone' => $rawPhone,
                    'search_query' => ! $isPlaceholderPhone ? $rawPhone : ($rawName !== '' ? $rawName : $rawPhone),
                    'order_count' => 0,
                    'total_gallons' => 0,
                    'total_spent' => 0,
                ];
            }

            if ($rawName !== '' && (mb_strlen($rawName) >= mb_strlen($grouped[$key]['customer_name']) || $grouped[$key]['customer_name'] === $grouped[$key]['customer_phone'])) {
                $grouped[$key]['customer_name'] = $rawName;
            }

            $grouped[$key]['order_count']++;
            $grouped[$key]['total_gallons'] += (int) ($order->quantity ?? 0);
            $grouped[$key]['total_spent'] += (int) ($order->total ?? 0);
        }

        return collect($grouped)
            ->sort(function (array $a, array $b): int {
                return [$b['order_count'], $b['total_gallons'], $b['total_spent']]
                    <=> [$a['order_count'], $a['total_gallons'], $a['total_spent']];
            })
            ->take(5)
            ->map(fn (array $row): object => (object) $row)
            ->values();
    }

    /**
     * Menghitung skala sumbu Y yang rapi dan mudah dibaca untuk grafik.
     *
     * @return array{max: int, step: int, ticks: array<int, array{value: int, label: string}>}
     */
    protected function buildNiceAxisScale(int $rawMax, int $intervals = 3, int $defaultMax = 600): array
    {
        return ChartFormatter::niceAxisScale($rawMax, $intervals, $defaultMax);
    }
}
