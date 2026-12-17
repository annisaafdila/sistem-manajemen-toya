<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Agent;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\GallonLoan;
use App\Models\Income;
use App\Models\Order;
use App\Models\Setting;
use App\Models\TankRefill;
use App\Support\AdminBootstrap;
use App\Support\ChartFormatter;
use App\Support\FinanceAnalyticsBuilder;
use App\Support\ToyaExcelReportBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminFinanceReportController extends Controller
{
    /**
     * Bagian 3, 4 & 5 Flowchart: Pencatatan Keuangan, Laporan Harian/Bulanan/Tahunan,
     * Pengeluaran + Bukti Nota, Laba/Rugi, Arus Kas, Piutang & Stok.
     */
    public function index(Request $request)
    {
        AdminBootstrap::ensureCatalogAndSettings();

        $period = (string) $request->query('period', 'monthly'); // daily, weekly, monthly, yearly, custom
        $orderSource = trim((string) $request->query('order_source', ''));
        $dateFrom = (string) $request->query('date_from', '');
        $dateTo = (string) $request->query('date_to', '');
        $tabParam = (string) $request->query('tab', '');

        $currentYear = (int) now()->year;

        // Session hanya digunakan jika request datang tanpa query filter (misal: navigasi kembali dari menu lain)
        $isDirectMenuNavigation = ! $request->has('year') && ! $request->has('tahun')
            && ! $request->has('month') && ! $request->has('bulan')
            && ! $request->has('tab') && ! $request->has('period')
            && ! $request->has('date_from') && ! $request->has('date_to');

        if ($request->has('reset_filter')) {
            $request->session()->forget(['report_selected_year', 'report_selected_month', 'report_active_tab']);
        }

        if ($request->has('year') || $request->has('tahun')) {
            $rawYear = (int) $request->query('year', $request->query('tahun', $currentYear));
            $selectedYear = ($rawYear >= 2020 && $rawYear <= $currentYear + 2) ? $rawYear : $currentYear;
            $request->session()->put('report_selected_year', $selectedYear);
        } elseif ($isDirectMenuNavigation && $request->session()->has('report_selected_year')) {
            $selectedYear = (int) $request->session()->get('report_selected_year', $currentYear);
            if ($selectedYear < 2020 || $selectedYear > $currentYear + 2) {
                $selectedYear = $currentYear;
            }
        } else {
            $selectedYear = $currentYear;
        }

        $availableYears = ChartFormatter::availableYears($selectedYear);
        $monthOptions = ChartFormatter::monthNames();

        if ($request->has('month') || $request->has('bulan')) {
            $monthVal = $request->query('month', $request->query('bulan'));
            if ($monthVal === '' || $monthVal === 'all' || (int) $monthVal === 0) {
                $selectedMonth = null;
                $request->session()->forget('report_selected_month');
            } else {
                $rawMonth = (int) $monthVal;
                $selectedMonth = ($rawMonth >= 1 && $rawMonth <= 12) ? $rawMonth : null;
                if ($selectedMonth !== null) {
                    $request->session()->put('report_selected_month', $selectedMonth);
                } else {
                    $request->session()->forget('report_selected_month');
                }
            }
        } elseif ($isDirectMenuNavigation && $request->session()->has('report_selected_month')) {
            $savedMonth = $request->session()->get('report_selected_month');
            $selectedMonth = ($savedMonth && (int) $savedMonth >= 1 && (int) $savedMonth <= 12) ? (int) $savedMonth : null;
        } else {
            $selectedMonth = null;
        }

        $hasCustomDateRange = false;
        if ($request->filled('date_from') && $request->filled('date_to')) {
            try {
                $fromC = Carbon::parse($dateFrom)->startOfDay();
                $toC = Carbon::parse($dateTo)->endOfDay();
                if ($fromC->gt($toC)) {
                    $temp = $fromC;
                    $fromC = $toC;
                    $toC = $temp;
                }
                $dateFrom = $fromC->toDateString();
                $dateTo = $toC->toDateString();
                $hasCustomDateRange = true;
                $period = 'custom';
                $selectedYear = (int) $fromC->year;
                $selectedMonth = ((int) $fromC->month === (int) $toC->month) ? (int) $fromC->month : null;
            } catch (\Throwable) {
                $hasCustomDateRange = false;
            }
        }

        if (in_array($tabParam, ['yearly', 'monthly', 'products', 'customers', 'target'], true)) {
            $activeTab = $tabParam;
            $request->session()->put('report_active_tab', $activeTab);
        } elseif ($isDirectMenuNavigation && $request->session()->has('report_active_tab')) {
            $activeTab = (string) $request->session()->get('report_active_tab');
        } elseif ($hasCustomDateRange || $selectedMonth !== null || $request->filled('period') || $request->filled('order_source') || $request->query('section') === 'pengeluaran') {
            $activeTab = 'monthly';
        } else {
            $activeTab = 'yearly';
        }

        if (! $hasCustomDateRange) {
            if ($selectedMonth !== null && ($dateFrom === '' || $dateTo === '')) {
                $monthStart = Carbon::create($selectedYear, $selectedMonth, 1)->startOfMonth();
                $dateFrom = $monthStart->toDateString();
                $dateTo = $monthStart->copy()->endOfMonth()->toDateString();
                $period = 'custom';
            } elseif ($period === 'daily') {
                $dateFrom = now()->toDateString();
                $dateTo = now()->toDateString();
            } elseif ($period === 'weekly') {
                $dateFrom = Carbon::today()->subDays(6)->toDateString();
                $dateTo = now()->toDateString();
            } elseif ($period === 'yearly') {
                $dateFrom = Carbon::create($selectedYear, 1, 1)->toDateString();
                $dateTo = Carbon::create($selectedYear, 12, 31)->toDateString();
            } elseif ($period === 'monthly' && ($dateFrom === '' || $dateTo === '')) {
                if ($selectedMonth !== null) {
                    $monthAnchor = Carbon::create($selectedYear, $selectedMonth, 1);
                    $dateFrom = $monthAnchor->copy()->startOfMonth()->toDateString();
                    $dateTo = $monthAnchor->copy()->endOfMonth()->toDateString();
                } else {
                    $dateFrom = Carbon::create($selectedYear, 1, 1)->toDateString();
                    $dateTo = Carbon::create($selectedYear, 12, 31)->toDateString();
                }
            } elseif ($dateFrom === '' || $dateTo === '') {
                if ($selectedMonth !== null) {
                    $monthAnchor = Carbon::create($selectedYear, $selectedMonth, 1);
                    $dateFrom = $monthAnchor->copy()->startOfMonth()->toDateString();
                    $dateTo = $monthAnchor->copy()->endOfMonth()->toDateString();
                } else {
                    $dateFrom = Carbon::create($selectedYear, 1, 1)->toDateString();
                    $dateTo = Carbon::create($selectedYear, 12, 31)->toDateString();
                }
            }
        }

        // Query dasar dalam rentang tanggal
        $periodQuery = Order::whereDate('created_at', '>=', $dateFrom)
            ->whereDate('created_at', '<=', $dateTo);

        if ($orderSource !== '' && Schema::hasColumn('orders', 'order_source')) {
            if ($orderSource === 'website') {
                $periodQuery->where(function ($q) {
                    $q->where('order_source', 'website')
                        ->orWhere(function ($q2) {
                            $q2->whereNull('order_source')->where('is_manual', false);
                        });
                });
            } else {
                $periodQuery->where('order_source', $orderSource);
            }
        }

        // Pesanan tidak dibatalkan & sudah diterima/ACC (penjualan aktif)
        $validQuery = (clone $periodQuery)->whereNotIn('status', ['dibatalkan', 'menunggu_konfirmasi']);

        // 1. Total pesanan (seluruh pesanan yang masuk pada rentang tanggal) & pesanan aktif
        $totalOrdersAll = (clone $periodQuery)->count();
        $totalValidOrders = (clone $validQuery)->count();

        // 2. Total nilai penjualan vs Pembayaran Diterima (Pendapatan Terealisasi) vs Piutang (Belum Dibayar / Sebagian)
        $validOrdersCollection = (clone $validQuery)->get();
        $totalSalesValue = (int) $validOrdersCollection->sum('total');

        $realizedRevenue = 0;
        $salesBySource = [
            'website' => ['label' => 'Penjualan dari Website (Otomatis)', 'orders' => 0, 'gallons' => 0, 'total' => 0],
            'whatsapp' => ['label' => 'Penjualan dari WhatsApp (Input Manual)', 'orders' => 0, 'gallons' => 0, 'total' => 0],
            'langsung' => ['label' => 'Penjualan Langsung (Input Manual)', 'orders' => 0, 'gallons' => 0, 'total' => 0],
        ];

        foreach ($validOrdersCollection as $ord) {
            if ($ord->payment_status === 'lunas' || $ord->status === 'selesai') {
                $realizedRevenue += (int) $ord->total;
            } elseif ($ord->payment_status === 'sebagian') {
                $realizedRevenue += $ord->effectivePaidAmount();
            }

            $srcKey = $ord->orderSourceKey();
            $salesBySource[$srcKey]['orders']++;
            $salesBySource[$srcKey]['gallons'] += (int) $ord->quantity;
            $salesBySource[$srcKey]['total'] += (int) $ord->total;
        }

        $unrealizedSalesValue = max(0, $totalSalesValue - $realizedRevenue);

        // 3. Total ongkos kirim (dari pesanan tidak dibatalkan)
        $totalShippingCost = (int) (clone $validQuery)->sum('shipping_cost');

        // 4. Jumlah isi ulang & kemasan galon terjual
        $qtyIsiUlangSold = (int) (clone $validQuery)->sum('qty_isi_ulang');
        $qtyGalonBaruSold = (int) (clone $validQuery)->sum('qty_galon_baru');

        // Kompatibilitas pesanan format lama
        $legacyRows = (clone $validQuery)
            ->where('qty_isi_ulang', 0)
            ->where('qty_galon_baru', 0)
            ->get(['product_type', 'quantity']);
        foreach ($legacyRows as $leg) {
            if ($leg->product_type === 'galon_baru') {
                $qtyGalonBaruSold += (int) $leg->quantity;
            } else {
                $qtyIsiUlangSold += (int) $leg->quantity;
            }
        }

        // 5. Jumlah pesanan selesai & dibatalkan
        $completedOrdersCount = (clone $periodQuery)->where('status', 'selesai')->count();
        $cancelledOrdersCount = (clone $periodQuery)->where('status', 'dibatalkan')->count();

        // 6. Rincian status pembayaran per metode (COD/Tunai vs Transfer vs QRIS vs Piutang)
        $paymentBreakdown = [
            'cod_lunas' => (int) (clone $validQuery)->whereIn('payment_method', ['cod', 'tunai', 'piutang'])->where('payment_status', 'lunas')->sum('total'),
            'cod_belum' => (int) (clone $validQuery)->whereIn('payment_method', ['cod', 'tunai', 'piutang'])->whereIn('payment_status', ['belum_dibayar', 'sebagian'])->sum('total'),
            'transfer_lunas' => (int) (clone $validQuery)->where('payment_method', 'transfer')->where('payment_status', 'lunas')->sum('total'),
            'transfer_belum' => (int) (clone $validQuery)->where('payment_method', 'transfer')->whereIn('payment_status', ['belum_dibayar', 'sebagian'])->sum('total'),
            'qris_lunas' => (int) (clone $validQuery)->where('payment_method', 'qris')->where('payment_status', 'lunas')->sum('total'),
            'qris_belum' => (int) (clone $validQuery)->where('payment_method', 'qris')->whereIn('payment_status', ['belum_dibayar', 'sebagian'])->sum('total'),
        ];

        // 7. Data Pengeluaran Operasional & Laba/Rugi (Flowchart Bagian 3 & 5)
        $expenses = collect();
        $totalExpenses = 0;
        try {
            if (Schema::hasTable('expenses')) {
                $expenses = Expense::whereDate('expense_date', '>=', $dateFrom)
                    ->whereDate('expense_date', '<=', $dateTo)
                    ->latest('expense_date')
                    ->latest('id')
                    ->get();
                $totalExpenses = (int) $expenses->sum('amount');
            }
        } catch (\Throwable) {
        }

        // Pemasukan Lain Selain Galon
        $otherIncomes = collect();
        $totalOtherIncome = 0;
        try {
            if (Schema::hasTable('incomes')) {
                $otherIncomes = Income::whereDate('income_date', '>=', $dateFrom)
                    ->whereDate('income_date', '<=', $dateTo)
                    ->latest('income_date')
                    ->latest('id')
                    ->get();
                $totalOtherIncome = (int) $otherIncomes->sum('amount');
            }
        } catch (\Throwable) {
        }

        $realizedRevenue += $totalOtherIncome;
        $totalSalesValue += $totalOtherIncome;
        $netProfitCash = $realizedRevenue - $totalExpenses;

        // 8. Daftar Piutang Pelanggan (Pesanan aktif yang belum lunas / bayar sebagian)
        $receivableOrders = (clone $validQuery)
            ->whereIn('payment_status', ['belum_dibayar', 'sebagian'])
            ->latest('created_at')
            ->limit(15)
            ->get();

        // 9. Ringkasan Data Stok untuk Laporan
        $stockSummary = [
            'water_ready' => (int) Setting::getValue('stock_water_ready', 120),
            'empty_gallons' => (int) Setting::getValue('stock_empty_gallons', 80),
            'loaned' => 0,
        ];
        try {
            if (Schema::hasTable('gallon_loans')) {
                $stockSummary['loaned'] = (int) GallonLoan::whereIn('status', ['dipinjam', 'sebagian_kembali'])
                    ->selectRaw('COALESCE(SUM(quantity_loaned - quantity_returned), 0) as rem')
                    ->value('rem');
            }
        } catch (\Throwable) {
        }

        // 10. Tabel rekap transaksi (menggunakan pagination)
        $transactions = (clone $periodQuery)
            ->latest('created_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        // 11. Analitik Ringkasan Tahunan, Tren Harian, Produk, Pelanggan & Target Laba
        $dailyTrend = FinanceAnalyticsBuilder::buildDailyTrend($dateFrom, $dateTo, $validOrdersCollection);
        $yearlyData = $this->buildYearlyAnalytics($selectedYear, $selectedMonth);
        $targetAnalysis = $this->buildMonthlyTargetDecisionAnalytics($selectedYear, $selectedMonth);
        $tankYieldSummary = $this->buildTankYieldSummary($selectedYear, $selectedMonth);

        return view('admin.finance.index', array_merge([
            'activeTab' => $activeTab,
            'selectedYear' => $selectedYear,
            'selectedMonth' => $selectedMonth,
            'availableYears' => $availableYears,
            'monthOptions' => $monthOptions,
            'targetAnalysis' => $targetAnalysis,
            'tankYieldSummary' => $tankYieldSummary,
            'period' => $period,
            'orderSource' => $orderSource,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'hasCustomDateRange' => $hasCustomDateRange,
            'totalOrdersAll' => $totalOrdersAll,
            'totalValidOrders' => $totalValidOrders,
            'totalSalesValue' => $totalSalesValue,
            'realizedRevenue' => $realizedRevenue,
            'unrealizedSalesValue' => $unrealizedSalesValue,
            'totalShippingCost' => $totalShippingCost,
            'qtyIsiUlangSold' => $qtyIsiUlangSold,
            'qtyGalonBaruSold' => $qtyGalonBaruSold,
            'completedOrdersCount' => $completedOrdersCount,
            'cancelledOrdersCount' => $cancelledOrdersCount,
            'paymentBreakdown' => $paymentBreakdown,
            'salesBySource' => $salesBySource,
            'expenses' => $expenses,
            'totalExpenses' => $totalExpenses,
            'otherIncomes' => $otherIncomes,
            'totalOtherIncome' => $totalOtherIncome,
            'netProfitCash' => $netProfitCash,
            'receivableOrders' => $receivableOrders,
            'stockSummary' => $stockSummary,
            'transactions' => $transactions,
            'dailyTrend' => $dailyTrend,
        ], $yearlyData));
    }

    /**
     * Mengumpulkan data analitik 12 bulan untuk tab Ringkasan Tahunan serta analitik Produk & Pelanggan.
     *
     * @return array<string, mixed>
     */
    protected function buildYearlyAnalytics(int $selectedYear, ?int $selectedMonth = null): array
    {
        $shortMonths = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];
        $fullMonths = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        $monthlyReport = [];
        foreach ($shortMonths as $mNum => $shortName) {
            $startOfM = Carbon::create($selectedYear, $mNum, 1);
            $monthlyReport[$mNum] = [
                'month' => $mNum,
                'short_label' => $shortName,
                'full_label' => $fullMonths[$mNum],
                'start_date' => $startOfM->toDateString(),
                'end_date' => $startOfM->copy()->endOfMonth()->toDateString(),
                'income' => 0,
                'expense' => 0,
                'profit' => 0,
                'profit_after_receivable' => 0,
                'piutang' => 0,
                'omzet' => 0,
                'gallons' => 0,
                'new_customers' => 0,
                'income_pct' => 0,
                'expense_pct' => 0,
                'compact_income' => 'Rp 0',
                'compact_expense' => 'Rp 0',
                'compact_profit' => 'Rp 0',
                'compact_profit_after_receivable' => 'Rp 0',
                'compact_piutang' => 'Rp 0',
            ];
        }

        $yearOrders = Order::query()
            ->whereYear('created_at', $selectedYear)
            ->whereNotIn('status', ['dibatalkan', 'menunggu_konfirmasi'])
            ->get([
                'id',
                'customer_name',
                'customer_phone',
                'product_type',
                'qty_isi_ulang',
                'qty_galon_baru',
                'quantity',
                'unit_price',
                'total',
                'paid_amount',
                'payment_status',
                'payment_method',
                'created_at',
            ]);

        $yearlySalesTotal = 0;
        $yearlyRevenue = 0;
        $yearlyGallons = 0;
        $yearlyPiutang = 0;
        $yearlyPiutangCount = 0;
        $isiUlangRevenue = 0;
        $galonBaruRevenue = 0;
        $payMethodTotals = [
            'cod_tunai' => 0,
            'transfer' => 0,
            'qris' => 0,
            'piutang' => 0,
        ];

        $latestActiveMonth = $selectedYear === (int) now()->year ? (int) now()->month : 12;

        foreach ($yearOrders as $ord) {
            $m = $ord->created_at ? (int) $ord->created_at->month : (int) now()->month;
            $qty = max((int) $ord->quantity, (int) ($ord->qty_isi_ulang + $ord->qty_galon_baru));
            $orderTotal = (int) $ord->total;
            $orderReceivable = (int) $ord->remainingReceivable();
            $orderPaid = max(0, $orderTotal - $orderReceivable);

            $yearlySalesTotal += $orderTotal;
            $yearlyRevenue += $orderPaid;
            $yearlyGallons += $qty;

            if ($orderReceivable > 0) {
                $yearlyPiutang += $orderReceivable;
                $yearlyPiutangCount++;
            }

            if (isset($monthlyReport[$m])) {
                $monthlyReport[$m]['income'] += $orderPaid;
                $monthlyReport[$m]['piutang'] += $orderReceivable;
                $monthlyReport[$m]['omzet'] += $orderTotal;
                $monthlyReport[$m]['gallons'] += $qty;
                if ($m > $latestActiveMonth) {
                    $latestActiveMonth = $m;
                }
            }

            if ((int) $ord->qty_isi_ulang > 0 || (int) $ord->qty_galon_baru > 0) {
                $isiUlangRevenue += (int) $ord->qty_isi_ulang * $ord->historicalPriceIsiUlang();
                $galonBaruRevenue += (int) $ord->qty_galon_baru * $ord->historicalPriceGalonBaru();
            } elseif ($ord->product_type === 'galon_baru') {
                $galonBaruRevenue += $orderTotal;
            } else {
                $isiUlangRevenue += $orderTotal;
            }

            $pm = strtolower((string) $ord->payment_method);
            if (in_array($pm, ['cod', 'tunai'], true)) {
                $payMethodTotals['cod_tunai'] += $orderTotal;
            } elseif ($pm === 'transfer') {
                $payMethodTotals['transfer'] += $orderTotal;
            } elseif ($pm === 'qris') {
                $payMethodTotals['qris'] += $orderTotal;
            } elseif ($pm === 'piutang') {
                $payMethodTotals['piutang'] += $orderTotal;
            }
        }

        $yearExpenseRows = collect();
        $yearlyExpenses = 0;
        $expenseCategoryTotals = [];
        try {
            if (Schema::hasTable('expenses')) {
                $yearExpenseRows = Expense::query()
                    ->whereYear('expense_date', $selectedYear)
                    ->get(['category', 'amount', 'expense_date']);

                foreach ($yearExpenseRows as $exp) {
                    $amt = (int) $exp->amount;
                    $yearlyExpenses += $amt;
                    $m = $exp->expense_date ? (int) $exp->expense_date->month : (int) now()->month;
                    if (isset($monthlyReport[$m])) {
                        $monthlyReport[$m]['expense'] += $amt;
                    }
                    $cat = (string) ($exp->category ?: 'lainnya');
                    $expenseCategoryTotals[$cat] = ($expenseCategoryTotals[$cat] ?? 0) + $amt;
                }
            }
        } catch (\Throwable) {
        }

        // Data Pemasukan Lain Non-Galon Tahunan
        $yearIncomeRows = collect();
        $yearlyOtherIncome = 0;
        $yearlyOtherIncomeCount = 0;
        try {
            if (Schema::hasTable('incomes')) {
                $yearIncomeRows = Income::query()
                    ->whereYear('income_date', $selectedYear)
                    ->get(['category', 'amount', 'income_date']);

                foreach ($yearIncomeRows as $inc) {
                    $amt = (int) $inc->amount;
                    $yearlyOtherIncome += $amt;
                    $m = $inc->income_date ? (int) $inc->income_date->month : (int) now()->month;
                    if (isset($monthlyReport[$m])) {
                        $monthlyReport[$m]['income'] += $amt;
                        if ($m > $latestActiveMonth) {
                            $latestActiveMonth = $m;
                        }
                    }
                }
                $yearlyOtherIncomeCount = $yearIncomeRows->count();
            }
        } catch (\Throwable) {
        }

        // Data Penjualan / Pemasukan Agen (Pengecer)
        $agentRevenueTotal = 0;
        $agentOrdersCount = 0;
        $agentGallonsTotal = 0;
        $agentSummaryList = [];
        try {
            $agentsCollection = Schema::hasTable('agents') ? Agent::where('is_active', true)->get() : collect();
            $agentPhones = $agentsCollection->map(fn ($a) => Order::normalizePhone($a->phone))->filter()->unique()->values()->all();
            $agentNames = $agentsCollection->map(fn ($a) => strtolower(trim((string) $a->name)))->filter()->unique()->values()->all();

            $agentCustomerMap = [];
            if (Schema::hasTable('customers')) {
                $agentCustomersRows = Customer::query()
                    ->where(function ($q) use ($agentPhones, $agentNames): void {
                        $q->where('special_notes', 'like', '%agen%')
                            ->orWhere('name', 'like', '%agen%');
                        if (! empty($agentPhones)) {
                            $q->orWhereIn('phone', $agentPhones);
                        }
                        foreach ($agentNames as $aName) {
                            $q->orWhereRaw('LOWER(TRIM(name)) = ?', [$aName]);
                        }
                    })
                    ->get(['id', 'name', 'phone']);

                foreach ($agentCustomersRows as $acRow) {
                    $agentCustomerMap[(int) $acRow->id] = (string) $acRow->name;
                }
            }

            $relevantOrders = (clone $validQuery)->get();
            foreach ($relevantOrders as $rOrd) {
                $cPhone = Order::normalizePhone($rOrd->customer_phone);
                $cName = strtolower(trim((string) $rOrd->customer_name));
                $isAgent = false;
                $matchedAgentName = '';

                if ($cPhone !== '' && in_array($cPhone, $agentPhones, true)) {
                    $isAgent = true;
                    $matchedAgent = $agentsCollection->first(fn ($a) => Order::normalizePhone($a->phone) === $cPhone);
                    $matchedAgentName = $matchedAgent ? $matchedAgent->name : (string) $rOrd->customer_name;
                } elseif ($cName !== '' && ! empty($agentNames)) {
                    foreach ($agentNames as $aName) {
                        if ($cName === $aName || str_contains($cName, $aName)) {
                            $isAgent = true;
                            $matchedAgent = $agentsCollection->first(fn ($a) => strtolower(trim((string) $a->name)) === $aName);
                            $matchedAgentName = $matchedAgent ? $matchedAgent->name : (string) $rOrd->customer_name;
                            break;
                        }
                    }
                }

                if (! $isAgent && ! empty($rOrd->customer_id) && isset($agentCustomerMap[(int) $rOrd->customer_id])) {
                    $isAgent = true;
                    $matchedAgentName = $agentCustomerMap[(int) $rOrd->customer_id] ?: (string) $rOrd->customer_name;
                }

                if (! $isAgent && (str_contains($cName, 'agen') || str_contains(strtolower((string) $rOrd->notes), 'agen'))) {
                    $isAgent = true;
                    $matchedAgentName = (string) ($rOrd->customer_name ?: 'Agen');
                }

                if ($isAgent) {
                    $ordAmt = (int) $rOrd->total;
                    $ordQty = max((int) $rOrd->quantity, (int) ($rOrd->qty_isi_ulang + $rOrd->qty_galon_baru));
                    $agentRevenueTotal += $ordAmt;
                    $agentOrdersCount++;
                    $agentGallonsTotal += $ordQty;

                    $aKey = trim($matchedAgentName) !== '' ? trim($matchedAgentName) : 'Agen';
                    if (! isset($agentSummaryList[$aKey])) {
                        $agentSummaryList[$aKey] = [
                            'name' => $aKey,
                            'orders' => 0,
                            'gallons' => 0,
                            'total' => 0,
                        ];
                    }
                    $agentSummaryList[$aKey]['orders']++;
                    $agentSummaryList[$aKey]['gallons'] += $ordQty;
                    $agentSummaryList[$aKey]['total'] += $ordAmt;
                }
            }
            uasort($agentSummaryList, fn ($a, $b) => $b['total'] <=> $a['total']);
        } catch (\Throwable) {
        }

        // Hitung pelanggan baru berdasarkan tanggal order pertama sepanjang waktu
        $yearlyNewCustomers = 0;
        try {
            $firstOrders = Order::query()
                ->whereNotIn('status', ['dibatalkan', 'menunggu_konfirmasi'])
                ->whereNotIn('customer_phone', ['6280000000000', '080000000000', ''])
                ->selectRaw('customer_phone, MIN(created_at) as first_order_at')
                ->groupBy('customer_phone')
                ->get();

            foreach ($firstOrders as $fo) {
                if (empty($fo->first_order_at)) {
                    continue;
                }
                $firstDt = Carbon::parse($fo->first_order_at);
                if ((int) $firstDt->year === $selectedYear) {
                    $yearlyNewCustomers++;
                    $fm = (int) $firstDt->month;
                    if (isset($monthlyReport[$fm])) {
                        $monthlyReport[$fm]['new_customers']++;
                    }
                }
                $yearlyOtherIncomeCount = $yearIncomeRows->count();
            }
        } catch (\Throwable) {
        }

        $isMonthFiltered = ($selectedMonth !== null);
        $kpiScopeLabel = $isMonthFiltered ? 'Bulan '.$fullMonths[$selectedMonth].' '.$selectedYear : 'Tahun '.$selectedYear;

        if ($isMonthFiltered) {
            $monthOrders = $yearOrders->filter(fn ($ord) => $ord->created_at && (int) $ord->created_at->month === $selectedMonth);
            $monthExpenseList = $yearExpenseRows->filter(fn ($exp) => $exp->expense_date && (int) $exp->expense_date->month === $selectedMonth);
            $monthIncomeList = $yearIncomeRows->filter(fn ($inc) => $inc->income_date && (int) $inc->income_date->month === $selectedMonth);

            $scopeSalesTotal = (int) $monthOrders->sum('total');
            $scopeRevenue = 0;
            $scopeGallons = 0;
            $scopePiutang = 0;
            $scopePiutangCount = 0;
            $scopeIsiUlangRevenue = 0;
            $scopeGalonBaruRevenue = 0;
            $scopePayMethodTotals = [
                'cod_tunai' => 0,
                'transfer' => 0,
                'qris' => 0,
                'piutang' => 0,
            ];

            foreach ($monthOrders as $ord) {
                $qty = max((int) $ord->quantity, (int) ($ord->qty_isi_ulang + $ord->qty_galon_baru));
                $orderTotal = (int) $ord->total;
                $orderReceivable = (int) $ord->remainingReceivable();
                $orderPaid = max(0, $orderTotal - $orderReceivable);

                $scopeRevenue += $orderPaid;
                $scopeGallons += $qty;

                if ($orderReceivable > 0) {
                    $scopePiutang += $orderReceivable;
                    $scopePiutangCount++;
                }

                if ((int) $ord->qty_isi_ulang > 0 || (int) $ord->qty_galon_baru > 0) {
                    $scopeIsiUlangRevenue += (int) $ord->qty_isi_ulang * $ord->historicalPriceIsiUlang();
                    $scopeGalonBaruRevenue += (int) $ord->qty_galon_baru * $ord->historicalPriceGalonBaru();
                } elseif ($ord->product_type === 'galon_baru') {
                    $scopeGalonBaruRevenue += $orderTotal;
                } else {
                    $scopeIsiUlangRevenue += $orderTotal;
                }

                $pm = strtolower((string) $ord->payment_method);
                if (in_array($pm, ['cod', 'tunai'], true)) {
                    $scopePayMethodTotals['cod_tunai'] += $orderTotal;
                } elseif ($pm === 'transfer') {
                    $scopePayMethodTotals['transfer'] += $orderTotal;
                } elseif ($pm === 'qris') {
                    $scopePayMethodTotals['qris'] += $orderTotal;
                } elseif ($pm === 'piutang') {
                    $scopePayMethodTotals['piutang'] += $orderTotal;
                }
            }

            $scopeExpenses = (int) $monthExpenseList->sum('amount');
            $scopeExpenseCatTotals = [];
            foreach ($monthExpenseList as $exp) {
                $amt = (int) $exp->amount;
                $cat = (string) ($exp->category ?: 'lainnya');
                $scopeExpenseCatTotals[$cat] = ($scopeExpenseCatTotals[$cat] ?? 0) + $amt;
            }

            $scopeOtherIncome = (int) $monthIncomeList->sum('amount');
            $scopeOtherIncomeCount = $monthIncomeList->count();
            $scopeNewCustomers = (int) ($monthlyReport[$selectedMonth]['new_customers'] ?? 0);

            // Override for selected month
            $yearlySalesTotal = $scopeSalesTotal;
            $yearlyRevenue = $scopeRevenue;
            $yearlyGallons = $scopeGallons;
            $yearlyPiutang = $scopePiutang;
            $yearlyPiutangCount = $scopePiutangCount;
            $isiUlangRevenue = $scopeIsiUlangRevenue;
            $galonBaruRevenue = $scopeGalonBaruRevenue;
            $payMethodTotals = $scopePayMethodTotals;
            $yearlyExpenses = $scopeExpenses;
            $expenseCategoryTotals = $scopeExpenseCatTotals;
            $yearlyOtherIncome = $scopeOtherIncome;
            $yearlyOtherIncomeCount = $scopeOtherIncomeCount;
            $yearlyNewCustomers = $scopeNewCustomers;
        }

        $maxMoney = 0;
        $maxProfit = 0;
        foreach ($monthlyReport as $mNum => &$row) {
            $row['profit'] = $row['income'] - $row['expense'];
            $row['profit_after_receivable'] = ($row['income'] + ($row['piutang'] ?? 0)) - $row['expense'];
            $row['compact_income'] = ChartFormatter::compactRupiah($row['income']);
            $row['compact_expense'] = ChartFormatter::compactRupiah($row['expense']);
            $row['compact_profit'] = ChartFormatter::compactRupiah($row['profit']);
            $row['compact_profit_after_receivable'] = ChartFormatter::compactRupiah($row['profit_after_receivable']);
            $row['compact_piutang'] = ChartFormatter::compactRupiah($row['piutang'] ?? 0);
            $row['compact_omzet'] = ChartFormatter::compactRupiah($row['omzet'] ?? 0);
            $maxMoney = max($maxMoney, $row['income'], $row['expense']);
            $maxProfit = max($maxProfit, $row['profit']);
        }
        unset($row);

        $moneyScale = ChartFormatter::niceAxisScale($maxMoney, 3, 6000000);
        $useMillionsForProfit = $maxProfit >= 1000000 || $maxProfit === 0;
        $profitScale = ChartFormatter::niceAxisScale($maxProfit, 3, 3000000, $useMillionsForProfit);

        foreach ($monthlyReport as &$row) {
            $row['income_pct'] = $row['income'] > 0 ? min(100, max(3, round(($row['income'] / $moneyScale['max']) * 100, 1))) : 0;
            $row['expense_pct'] = $row['expense'] > 0 ? min(100, max(3, round(($row['expense'] / $moneyScale['max']) * 100, 1))) : 0;
        }
        unset($row);

        // Komposisi Pengeluaran (Donut SVG)
        $palette = ['#3b82f6', '#f43f5e', '#10b981', '#f59e0b', '#8b5cf6', '#06b6d4', '#64748b'];
        $shortCategoryNames = [
            'stok_air' => 'Isi ulang tangki',
            'isi_ulang_tangki' => 'Isi ulang tangki',
            'bensin' => 'Bahan bakar (BBM)',
            'perawatan' => 'Perawatan alat',
            'perawatan_alat' => 'Perawatan alat',
            'gaji' => 'Gaji karyawan',
            'kasbon' => 'Kasbon karyawan',
            'marketing' => 'Beban marketing',
            'seragam' => 'Seragam tim',
            'servis_kendaraan' => 'Servis motor',
            'fee_agen' => 'Fee agen',
            'konsumsi' => 'Konsumsi tim',
            'peralatan' => 'Peralatan depot',
            'atk' => 'ATK & admin',
            'listrik' => 'Listrik & utilitas',
            'bahan_baku' => 'Bahan dan kemasan',
            'bahan_dan_kemasan' => 'Bahan dan kemasan',
            'lainnya' => 'Lainnya',
        ];
        arsort($expenseCategoryTotals);
        $expenseComposition = [];
        $circumference = 2 * M_PI * 52;
        $cumulativeOffset = 0.0;
        $idx = 0;

        foreach ($expenseCategoryTotals as $catKey => $catAmt) {
            if ($catAmt <= 0 || $yearlyExpenses <= 0) {
                continue;
            }
            $ratio = $catAmt / $yearlyExpenses;
            $segLength = $ratio * $circumference;
            $color = $palette[$idx % count($palette)];
            $expenseComposition[] = [
                'key' => $catKey,
                'label' => $shortCategoryNames[$catKey] ?? (Expense::CATEGORIES[$catKey] ?? ucfirst($catKey)),
                'amount' => $catAmt,
                'pct' => round($ratio * 100, 1),
                'color' => $color,
                'dash_array' => round($segLength, 2).' '.round($circumference - $segLength, 2),
                'dash_offset' => round(-$cumulativeOffset, 2),
            ];
            $cumulativeOffset += $segLength;
            $idx++;
        }

        // Pemasukan per Produk
        $prodSum = max(1, $isiUlangRevenue + $galonBaruRevenue);
        $isiPct = ($isiUlangRevenue + $galonBaruRevenue) > 0 ? (int) round(($isiUlangRevenue / $prodSum) * 100) : 0;
        $baruPct = ($isiUlangRevenue + $galonBaruRevenue) > 0 ? (100 - $isiPct) : 0;
        $productBreakdown = [
            [
                'label' => 'Isi Ulang',
                'amount' => $isiUlangRevenue,
                'compact' => ChartFormatter::compactRupiah($isiUlangRevenue),
                'pct' => $isiPct,
                'color' => '#3b82f6',
            ],
            [
                'label' => 'Beli Kemasan',
                'amount' => $galonBaruRevenue,
                'compact' => ChartFormatter::compactRupiah($galonBaruRevenue),
                'pct' => $baruPct,
                'color' => '#f43f5e',
            ],
        ];

        // Metode Pembayaran
        $payTotal = array_sum($payMethodTotals);
        $payMeta = [
            'cod_tunai' => ['label' => 'COD / Tunai', 'color' => '#10b981'],
            'transfer' => ['label' => 'Transfer', 'color' => '#f59e0b'],
            'qris' => ['label' => 'QRIS', 'color' => '#ec4899'],
            'piutang' => ['label' => 'Piutang', 'color' => '#6366f1'],
        ];
        $paymentMethodShares = [];
        foreach ($payMeta as $pmKey => $pmInfo) {
            if ($pmKey === 'piutang' && $payMethodTotals['piutang'] === 0) {
                continue;
            }
            $amt = $payMethodTotals[$pmKey];
            $pct = $payTotal > 0 ? (int) round(($amt / $payTotal) * 100) : 0;
            $paymentMethodShares[] = [
                'label' => $pmInfo['label'],
                'amount' => $amt,
                'compact' => ChartFormatter::compactRupiah($amt),
                'pct' => $pct,
                'color' => $pmInfo['color'],
            ];
        }

        $pureYearlyOrderRevenue = $yearlyRevenue;
        $totalYearlyRevenue = $yearlyRevenue + $yearlyOtherIncome;
        $totalYearlySales = $yearlySalesTotal + $yearlyOtherIncome;
        $yearlyProfit = $totalYearlyRevenue - $yearlyExpenses;
        $yearlyProfitAfterReceivables = ($totalYearlyRevenue + $yearlyPiutang) - $yearlyExpenses;
        $profitMarginPct = $totalYearlyRevenue > 0 ? (int) round(($yearlyProfit / $totalYearlyRevenue) * 100) : 0;
        if ($isMonthFiltered) {
            $daysInMonth = Carbon::create($selectedYear, $selectedMonth, 1)->daysInMonth;
            $avgMonthlyRevenue = (int) round($totalYearlyRevenue / max(1, $daysInMonth));
        } else {
            $avgMonthlyRevenue = (int) round($totalYearlyRevenue / max(1, $latestActiveMonth));
        }

        $monthlyValues = array_values($monthlyReport);
        $summaryInsights = FinanceAnalyticsBuilder::buildSummaryInsights(
            $selectedYear,
            $selectedMonth,
            $monthlyValues,
            $yearOrders,
            $totalYearlyRevenue,
            $yearlyProfit
        );
        $productAnalytics = FinanceAnalyticsBuilder::buildProductProfitability($selectedYear, $selectedMonth, $yearOrders);
        $customerAnalytics = FinanceAnalyticsBuilder::buildCustomerAnalytics($selectedYear, $selectedMonth, $yearOrders);

        $firstOrder = (clone $yearOrders)->sortBy('created_at')->first();
        $lastOrder = (clone $yearOrders)->sortByDesc('created_at')->first();
        $dateRangeExecutiveLabel = $firstOrder && $lastOrder && $firstOrder->created_at && $lastOrder->created_at
            ? 'Periode '.$firstOrder->created_at->translatedFormat('d M Y').' sampai '.$lastOrder->created_at->translatedFormat('d M Y')
            : ($isMonthFiltered ? 'Periode '.$kpiScopeLabel : 'Periode Tahun '.$selectedYear);
        $totalRegisteredCustomers = Schema::hasTable('customers') ? Customer::count() : 0;
        $dashboardProfit = (int) ($productAnalytics['productKpis']['profit'] ?? $yearlyProfit);
        $dashboardMarginPct = $totalYearlyRevenue > 0 ? round(($dashboardProfit / $totalYearlyRevenue) * 100, 1) : 0.0;

        return array_merge([
            'kpiScopeLabel' => $kpiScopeLabel,
            'isMonthFiltered' => $isMonthFiltered,
            'dateRangeExecutiveLabel' => $dateRangeExecutiveLabel,
            'totalRegisteredCustomers' => $totalRegisteredCustomers,
            'dashboardProfit' => $dashboardProfit,
            'dashboardMarginPct' => $dashboardMarginPct,
            'pureYearlyOrderRevenue' => $pureYearlyOrderRevenue,
            'compactPureYearlyOrderRevenue' => ChartFormatter::compactRupiah($pureYearlyOrderRevenue),
            'yearlyOtherIncome' => $yearlyOtherIncome,
            'yearlyOtherIncomeCount' => $yearlyOtherIncomeCount,
            'compactYearlyOtherIncome' => ChartFormatter::compactRupiah($yearlyOtherIncome),
            'yearlyRevenue' => $totalYearlyRevenue,
            'yearlySalesTotal' => $totalYearlySales,
            'compactYearlySalesTotal' => ChartFormatter::compactRupiah($totalYearlySales),
            'yearlyPiutang' => $yearlyPiutang,
            'yearlyPiutangCount' => $yearlyPiutangCount,
            'compactYearlyPiutang' => ChartFormatter::compactRupiah($yearlyPiutang),
            'yearlyExpenses' => $yearlyExpenses,
            'yearlyProfit' => $yearlyProfit,
            'yearlyProfitAfterReceivables' => $yearlyProfitAfterReceivables,
            'profitMarginPct' => $profitMarginPct,
            'yearlyGallons' => $yearlyGallons,
            'yearlyNewCustomers' => $yearlyNewCustomers,
            'avgMonthlyRevenue' => $avgMonthlyRevenue,
            'compactYearlyRevenue' => ChartFormatter::compactRupiah($totalYearlyRevenue),
            'compactYearlyExpenses' => ChartFormatter::compactRupiah($yearlyExpenses),
            'compactYearlyProfit' => ChartFormatter::compactRupiah($yearlyProfit),
            'compactAvgRevenue' => ChartFormatter::compactRupiah($avgMonthlyRevenue),
            'lastActiveMonthName' => $fullMonths[max(1, min(12, $latestActiveMonth))],
            'monthlyReport' => $monthlyValues,
            'yearlyMoneyScale' => $moneyScale,
            'yearlyProfitScale' => $profitScale,
            'profitInMillions' => $useMillionsForProfit,
            'expenseComposition' => $expenseComposition,
            'productBreakdown' => $productBreakdown,
            'paymentMethodShares' => $paymentMethodShares,
            'agentRevenueTotal' => $agentRevenueTotal,
            'agentOrdersCount' => $agentOrdersCount,
            'agentGallonsTotal' => $agentGallonsTotal,
            'agentSummaryList' => $agentSummaryList,
        ], $summaryInsights, $productAnalytics, $customerAnalytics);
    }

    /**
     * Simpan Pencatatan Pengeluaran Operasional beserta Upload Nota/Kuitansi (Flowchart Bagian 3).
     */
    public function storeExpense(Request $request)
    {
        if ($request->filled('amount')) {
            $cleaned = (int) preg_replace('/[^\d]/', '', (string) $request->input('amount'));
            $request->merge(['amount' => $cleaned]);
        }

        if ((string) $request->input('category') === '__custom__') {
            $request->validate([
                'custom_category' => ['required', 'string', 'min:2', 'max:50'],
            ], [
                'custom_category.required' => 'Tuliskan nama kategori baru agar jelas peruntukannya.',
            ]);
            $slug = Str::slug(trim((string) $request->input('custom_category')), '_');
            $request->merge(['category' => substr($slug !== '' ? $slug : 'kategori_khusus', 0, 50)]);
        }

        $data = $request->validate([
            'category' => ['required', 'string', 'max:50'],
            'amount' => ['required', 'integer', 'min:1', 'max:500000000'],
            'expense_date' => ['required', 'date'],
            'description' => ['required', 'string', 'max:255'],
            'payment_method' => ['nullable', 'string', 'in:tunai,transfer'],
            'receipt_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
        ], [
            'category.required' => 'Pilih kategori pengeluaran.',
            'amount.required' => 'Nominal pengeluaran wajib diisi.',
            'expense_date.required' => 'Tanggal pengeluaran wajib diisi.',
            'description.required' => 'Keterangan pengeluaran wajib diisi.',
            'receipt_file.mimes' => 'Bukti nota/kuitansi harus berupa gambar (JPG, PNG, WEBP) atau PDF.',
            'receipt_file.max' => 'Ukuran file bukti nota maksimal 4 MB.',
        ]);

        $receiptPath = null;
        if ($request->hasFile('receipt_file')) {
            $file = $request->file('receipt_file');
            $ext = $file->getClientOriginalExtension() ?: 'jpg';
            $name = 'nota-'.now()->format('Ymd-His').'-'.Str::lower(Str::random(6)).'.'.$ext;
            $dir = public_path('uploads/receipts');
            if (! is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            $file->move($dir, $name);
            $receiptPath = 'uploads/receipts/'.$name;
        }

        $adminName = Auth::user()?->name ?? 'Admin';
        $attrs = [
            'category' => $data['category'],
            'amount' => (int) $data['amount'],
            'expense_date' => $data['expense_date'],
            'description' => $data['description'],
            'created_by' => $adminName,
        ];

        if (Schema::hasColumn('expenses', 'payment_method')) {
            $attrs['payment_method'] = $data['payment_method'] ?? 'tunai';
        }

        if (Schema::hasColumn('expenses', 'receipt_path')) {
            $attrs['receipt_path'] = $receiptPath;
        }

        $expense = Expense::create($attrs);

        ActivityLog::record(
            'keuangan',
            'Catat Pengeluaran Operasional',
            "Mencatat pengeluaran [{$expense->categoryLabel()}] sebesar Rp ".number_format($expense->amount, 0, ',', '.')." ({$expense->description})".($receiptPath ? ' beserta bukti nota' : ''),
            'EXP-'.$expense->id
        );

        $expDate = Carbon::parse($data['expense_date']);

        return redirect()->route('admin.reports.index', [
            'tab' => 'monthly',
            'year' => $expDate->year,
            'month' => $expDate->month,
            'section' => 'pengeluaran',
        ])->with('success', 'Data pengeluaran operasional sebesar Rp '.number_format($expense->amount, 0, ',', '.').' berhasil dicatat.');
    }

    /**
     * Simpan Pencatatan Pemasukan Lain dari Laporan.
     */
    public function storeIncome(Request $request)
    {
        if ($request->filled('amount')) {
            $cleaned = (int) preg_replace('/[^\d]/', '', (string) $request->input('amount'));
            $request->merge(['amount' => $cleaned]);
        }

        if ((string) $request->input('category') === '__custom__') {
            $request->validate([
                'custom_category' => ['required', 'string', 'min:2', 'max:50'],
            ], [
                'custom_category.required' => 'Tuliskan nama kategori baru agar jelas peruntukannya.',
            ]);
            $slug = Str::slug(trim((string) $request->input('custom_category')), '_');
            $request->merge(['category' => substr($slug !== '' ? $slug : 'kategori_khusus', 0, 50)]);
        }

        $data = $request->validate([
            'category' => ['required', 'string', 'max:50'],
            'amount' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'income_date' => ['required', 'date'],
            'description' => ['required', 'string', 'max:255'],
            'payment_method' => ['nullable', 'string', 'in:tunai,transfer'],
            'receipt_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
        ], [
            'category.required' => 'Pilih kategori pemasukan.',
            'amount.required' => 'Nominal pemasukan wajib diisi.',
            'income_date.required' => 'Tanggal pemasukan wajib diisi.',
            'description.required' => 'Keterangan pemasukan wajib diisi.',
            'receipt_file.mimes' => 'Bukti kuitansi/nota harus berupa gambar (JPG, PNG, WEBP) atau PDF.',
            'receipt_file.max' => 'Ukuran file bukti maksimal 4 MB.',
        ]);

        $receiptPath = null;
        if ($request->hasFile('receipt_file')) {
            $file = $request->file('receipt_file');
            $ext = $file->getClientOriginalExtension() ?: 'jpg';
            $name = 'pemasukan-'.now()->format('Ymd-His').'-'.Str::lower(Str::random(6)).'.'.$ext;
            $dir = public_path('uploads/receipts');
            if (! is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            $file->move($dir, $name);
            $receiptPath = 'uploads/receipts/'.$name;
        }

        $adminName = Auth::user()?->name ?? 'Admin';
        $attrs = [
            'category' => $data['category'],
            'amount' => (int) $data['amount'],
            'income_date' => $data['income_date'],
            'description' => $data['description'],
            'payment_method' => $data['payment_method'] ?? 'tunai',
            'created_by' => $adminName,
            'is_imported' => false,
        ];

        if (Schema::hasColumn('incomes', 'receipt_path')) {
            $attrs['receipt_path'] = $receiptPath;
        }

        $income = Income::create($attrs);

        ActivityLog::record(
            'keuangan',
            'Catat Pemasukan Lain',
            "Mencatat pemasukan lain [{$income->categoryLabel()}] sebesar Rp ".number_format($income->amount, 0, ',', '.')." ({$income->description})".($receiptPath ? ' beserta bukti' : ''),
            'INC-'.$income->id
        );

        return back()->with('success', 'Data pemasukan lain sebesar Rp '.number_format($income->amount, 0, ',', '.').' berhasil dicatat.');
    }

    /**
     * Hapus Pencatatan Pengeluaran Operasional.
     */
    public function deleteExpense(Expense $expense)
    {
        $label = $expense->categoryLabel();
        $amount = (int) $expense->amount;
        $desc = $expense->description;

        $expense->delete();

        ActivityLog::record(
            'keuangan',
            'Hapus Pengeluaran Operasional',
            "Menghapus catatan pengeluaran [{$label}] Rp ".number_format($amount, 0, ',', '.')." ({$desc})"
        );

        return back()->with('success', 'Catatan pengeluaran berhasil dihapus.');
    }

    public function reconcileCod(Request $request)
    {
        $orderIds = (array) $request->input('order_ids', []);
        $count = 0;

        if (! empty($orderIds)) {
            $orders = Order::whereIn('id', $orderIds)->get();
            foreach ($orders as $order) {
                $upd = ['payment_status' => 'lunas'];
                if (Schema::hasColumn('orders', 'paid_amount')) {
                    $upd['paid_amount'] = (int) $order->total;
                }
                if (Schema::hasColumn('orders', 'paid_at')) {
                    $upd['paid_at'] = now();
                }
                if (Schema::hasColumn('orders', 'cod_reconciled')) {
                    $upd['cod_reconciled'] = true;
                }
                $order->update($upd);
                $count++;
            }

            ActivityLog::record(
                'keuangan',
                'Pelunasan Piutang / Setoran COD',
                "Melunasi {$count} pesanan piutang / setoran COD secara kolektif."
            );
        }

        return back()->with('success', "{$count} pesanan berhasil ditandai Lunas.");
    }

    /**
     * Ekspor Laporan Penjualan & Keuangan ke CSV/Excel.
     */
    public function exportExcel(Request $request): StreamedResponse
    {
        $period = (string) $request->query('period', '');
        $scope = (string) $request->query('scope', '');
        $dateFromParam = (string) $request->query('date_from', '');
        $monthParam = $request->query('month');
        $yearParam = (int) $request->query('year', now()->year);

        $isAll = $period === 'all'
            || $scope === 'all'
            || $request->has('all_data')
            || $dateFromParam === 'all'
            || $monthParam === 'all'
            || $request->query('year') === 'all';

        if ($isAll) {
            $dateFrom = 'all';
            $dateTo = 'all';
        } elseif ($monthParam && is_numeric($monthParam)) {
            $m = (int) $monthParam;
            $dateFrom = Carbon::create($yearParam, $m, 1)->startOfMonth()->toDateString();
            $dateTo = Carbon::create($yearParam, $m, 1)->endOfMonth()->toDateString();
        } else {
            $dateFrom = (string) $request->query('date_from', Carbon::today()->startOfMonth()->toDateString());
            $dateTo = (string) $request->query('date_to', now()->toDateString());
        }

        $exportType = (string) $request->query('export_type', 'sales');
        $orderSource = (string) $request->query('order_source', '');
        $format = strtolower((string) $request->query('format', 'csv'));

        if ($exportType === 'backup_toya') {
            $includeSales = $request->query('include_sales', '1') === '1';
            $includeIncomes = $request->query('include_incomes', '1') === '1';
            $includeExpenses = $request->query('include_expenses', '1') === '1';

            return ToyaExcelReportBuilder::downloadBackupWorkbook($includeSales, $includeIncomes, $includeExpenses, $dateFrom, $dateTo);
        }

        if ($format === 'xlsx') {
            return ToyaExcelReportBuilder::downloadTransactionWorkbook($exportType, $dateFrom, $dateTo, $orderSource);
        }

        if ($exportType === 'cashflow') {
            return $this->streamCashflowCsv($dateFrom, $dateTo);
        }

        if ($exportType === 'expenses') {
            return $this->streamExpensesCsv($dateFrom, $dateTo);
        }

        $orderQuery = Order::query();
        if ($dateFrom !== 'all') {
            $orderQuery->whereDate('created_at', '>=', $dateFrom)
                ->whereDate('created_at', '<=', $dateTo);
        }
        $orders = $orderQuery->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $filename = $dateFrom === 'all'
            ? 'laporan-penjualan-toya-semua-data.csv'
            : "laporan-penjualan-toya-{$dateFrom}-sd-{$dateTo}.csv";

        $logPeriod = $dateFrom === 'all' ? 'Semua Data' : "{$dateFrom} s/d {$dateTo}";
        ActivityLog::record('laporan', 'Ekspor Laporan CSV', "Mengunduh laporan penjualan periode {$logPeriod}");

        return response()->streamDownload(function () use ($orders) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'Nomor Order',
                'Nomor Nota',
                'Tanggal dan Waktu',
                'Sumber Pesanan',
                'Nama Pelanggan',
                'Nomor WhatsApp',
                'Desa / Kecamatan',
                'Isi Ulang (Galon)',
                'Beli Kemasan (Galon)',
                'Ongkos Kirim (Rp)',
                'Total Pembayaran (Rp)',
                'Metode Pengiriman',
                'Metode Pembayaran',
                'Status Pembayaran',
                'Status Pesanan',
            ]);

            foreach ($orders as $o) {
                fputcsv($out, [
                    $o->order_number,
                    $o->invoice_number ?: '-',
                    $o->created_at ? $o->created_at->format('Y-m-d H:i') : '-',
                    $o->orderSourceLabel(),
                    $o->customer_name,
                    $o->customer_phone,
                    $o->service_area ?: 'Depot TOYA',
                    $o->qty_isi_ulang,
                    $o->qty_galon_baru,
                    $o->shipping_cost,
                    $o->total,
                    $o->deliveryMethodLabel(),
                    $o->paymentMethodLabel(),
                    $o->paymentStatusLabel(),
                    $o->statusLabel(),
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Ekspor gabungan pemasukan & pengeluaran ke CSV/Excel.
     */
    protected function streamCashflowCsv(string $dateFrom, string $dateTo): StreamedResponse
    {
        $orderQuery = Order::whereNotIn('status', ['dibatalkan', 'menunggu_konfirmasi'])->orderByDesc('created_at');
        if ($dateFrom !== 'all') {
            $orderQuery->whereDate('created_at', '>=', $dateFrom)
                ->whereDate('created_at', '<=', $dateTo);
        }
        $orders = $orderQuery->get();

        $expenseQuery = Expense::orderByDesc('expense_date');
        if ($dateFrom !== 'all') {
            $expenseQuery->whereDate('expense_date', '>=', $dateFrom)
                ->whereDate('expense_date', '<=', $dateTo);
        }
        $expenses = Schema::hasTable('expenses') ? $expenseQuery->get() : collect();

        $rows = [];
        foreach ($orders as $ord) {
            $rows[] = [
                'sort_at' => $ord->created_at ? $ord->created_at->format('Y-m-d H:i') : ($dateFrom === 'all' ? now()->format('Y-m-d H:i') : $dateFrom),
                'date' => $ord->created_at ? $ord->created_at->format('Y-m-d') : ($dateFrom === 'all' ? now()->format('Y-m-d') : $dateFrom),
                'type' => 'Pemasukan',
                'description' => trim(($ord->order_number ?: '').' - '.($ord->customer_name ?: '')),
                'gallons' => (int) $ord->quantity,
                'amount' => (int) $ord->total,
                'meta' => $ord->paymentMethodLabel().' ('.$ord->paymentStatusLabel().')',
            ];
        }
        foreach ($expenses as $exp) {
            $rows[] = [
                'sort_at' => $exp->expense_date ? $exp->expense_date->format('Y-m-d 23:59') : ($dateFrom === 'all' ? now()->format('Y-m-d 23:59') : $dateFrom),
                'date' => $exp->expense_date ? $exp->expense_date->format('Y-m-d') : ($dateFrom === 'all' ? now()->format('Y-m-d') : $dateFrom),
                'type' => 'Pengeluaran',
                'description' => $exp->description ?: $exp->categoryLabel(),
                'gallons' => 0,
                'amount' => -1 * (int) $exp->amount,
                'meta' => $exp->categoryLabel(),
            ];
        }

        usort($rows, fn (array $a, array $b): int => strcmp($b['sort_at'], $a['sort_at']));

        $filename = $dateFrom === 'all'
            ? 'laporan-pemasukan-pengeluaran-toya-semua-data.csv'
            : "laporan-pemasukan-pengeluaran-toya-{$dateFrom}-sd-{$dateTo}.csv";

        $logPeriod = $dateFrom === 'all' ? 'Semua Data' : "{$dateFrom} s/d {$dateTo}";
        ActivityLog::record('laporan', 'Ekspor Arus Kas CSV', "Mengunduh pemasukan dan pengeluaran periode {$logPeriod}");

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, ['Tanggal', 'Jenis', 'Keterangan / Pelanggan', 'Jumlah Galon', 'Nominal (Rp)', 'Metode / Kategori']);

            foreach ($rows as $row) {
                fputcsv($out, [
                    $row['date'],
                    $row['type'],
                    $row['description'],
                    $row['gallons'],
                    $row['amount'],
                    $row['meta'],
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Ekspor khusus data pengeluaran operasional ke CSV/Excel.
     */
    protected function streamExpensesCsv(string $dateFrom, string $dateTo): StreamedResponse
    {
        $expenseQuery = Expense::orderByDesc('expense_date');
        if ($dateFrom !== 'all') {
            $expenseQuery->whereDate('expense_date', '>=', $dateFrom)
                ->whereDate('expense_date', '<=', $dateTo);
        }
        $expenses = Schema::hasTable('expenses')
            ? $expenseQuery->get()
            : collect();

        $filename = $dateFrom === 'all'
            ? 'laporan-pengeluaran-toya-semua-data.csv'
            : "laporan-pengeluaran-toya-{$dateFrom}-sd-{$dateTo}.csv";

        $logPeriod = $dateFrom === 'all' ? 'Semua Data' : "{$dateFrom} s/d {$dateTo}";
        ActivityLog::record('laporan', 'Ekspor Pengeluaran CSV', "Mengunduh pengeluaran periode {$logPeriod}");

        return response()->streamDownload(function () use ($expenses) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, ['Tanggal', 'Kategori', 'Keterangan', 'Nominal (Rp)', 'Dicatat Oleh']);

            foreach ($expenses as $exp) {
                fputcsv($out, [
                    $exp->expense_date ? $exp->expense_date->format('Y-m-d') : '-',
                    $exp->categoryLabel(),
                    $exp->description,
                    (int) $exp->amount,
                    $exp->created_by ?: 'Admin',
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function printReport(Request $request)
    {
        $dateFrom = (string) $request->query('date_from', Carbon::today()->startOfMonth()->toDateString());
        $dateTo = (string) $request->query('date_to', now()->toDateString());

        $orders = Order::whereDate('created_at', '>=', $dateFrom)
            ->whereDate('created_at', '<=', $dateTo)
            ->where('status', '!=', 'dibatalkan')
            ->orderByDesc('id')
            ->get();

        $expenses = collect();
        try {
            if (Schema::hasTable('expenses')) {
                $expenses = Expense::whereDate('expense_date', '>=', $dateFrom)
                    ->whereDate('expense_date', '<=', $dateTo)
                    ->latest('expense_date')
                    ->get();
            }
        } catch (\Throwable) {
        }

        ActivityLog::record('laporan', 'Cetak Laporan PDF', "Mencetak laporan penjualan & keuangan periode {$dateFrom} s/d {$dateTo}");

        return view('admin.finance.print-report', [
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'orders' => $orders,
            'expenses' => $expenses,
            'settings' => Setting::getAllMerged(),
        ]);
    }

    /**
     * Menyimpan target laba bersih bulanan untuk tab Analisis & Target Laba.
     */
    public function saveProfitTarget(Request $request)
    {
        $rawTarget = preg_replace('/[^0-9]/', '', (string) $request->input('monthly_profit_target', ''));
        $targetAmount = max(0, (int) $rawTarget);

        Setting::setValue('monthly_profit_target', (string) $targetAmount);

        ActivityLog::record(
            'laporan',
            'Ubah Target Laba Bulanan',
            'Mengatur target laba bersih bulanan menjadi Rp '.number_format($targetAmount, 0, ',', '.')
        );

        $params = ['tab' => 'target'];
        if ($request->filled('year')) {
            $params['year'] = (int) $request->input('year');
        }
        if ($request->filled('month')) {
            $params['month'] = (int) $request->input('month');
        }

        return redirect()
            ->route('admin.reports.index', $params)
            ->with('success', 'Target laba bulanan berhasil diperbarui menjadi Rp '.number_format($targetAmount, 0, ',', '.').'.');
    }

    /**
     * Menghitung analisis BEP galon, target penjualan bulanan untuk mencapai laba,
     * perbandingan bulan lalu, serta rekomendasi keputusan singkat berbasis data pesanan.
     *
     * @return array<string, mixed>
     */
    private function buildMonthlyTargetDecisionAnalytics(int $selectedYear, ?int $selectedMonth): array
    {
        $now = now();
        $monthNames = ChartFormatter::monthNames();

        $targetYear = $selectedYear;
        $targetMonth = $selectedMonth;

        // Jika filter di "Semua bulan", otomatis ambil bulan terbaru yang punya data pesanan pada tahun terpilih
        if ($targetMonth === null) {
            $latestInYear = Order::query()
                ->whereNotIn('status', ['dibatalkan', 'menunggu_konfirmasi'])
                ->whereYear('created_at', $targetYear)
                ->max('created_at');

            if ($latestInYear) {
                $latestC = Carbon::parse($latestInYear);
                $targetYear = (int) $latestC->year;
                $targetMonth = (int) $latestC->month;
            } else {
                $targetMonth = (int) $now->month;
            }
        }

        $periodStart = Carbon::create($targetYear, $targetMonth, 1)->startOfDay();
        $periodEnd = $periodStart->copy()->endOfMonth();
        $daysInMonth = (int) $periodStart->daysInMonth;
        $isCurrentMonth = ($targetYear === (int) $now->year && $targetMonth === (int) $now->month);
        $remainingDays = $isCurrentMonth ? max(1, (int) ($daysInMonth - $now->day + 1)) : 0;

        $prevDate = $periodStart->copy()->subMonth();
        $prevYear = (int) $prevDate->year;
        $prevMonth = (int) $prevDate->month;

        // Data pesanan bulan analisis
        $orders = Order::with('customer')
            ->whereNotIn('status', ['dibatalkan', 'menunggu_konfirmasi'])
            ->whereYear('created_at', $targetYear)
            ->whereMonth('created_at', $targetMonth)
            ->get();

        $actualGallons = (int) $orders->sum('quantity');
        $actualOrdersCount = $orders->count();
        $actualOmzet = (int) $orders->sum('total');
        $avgPricePerGallon = $actualGallons > 0
            ? (int) round($actualOmzet / $actualGallons)
            : (int) Setting::getValue('price_isi_ulang', 7000);

        // Piutang belum lunas pada bulan ini
        $unpaidOrders = $orders->filter(function (Order $o): bool {
            return $o->payment_status !== 'lunas' && $o->remainingReceivable() > 0;
        });
        $unpaidAmount = (int) $unpaidOrders->sum(fn (Order $o): int => $o->remainingReceivable());
        $unpaidCount = $unpaidOrders->count();
        $unpaidWithWaCount = $unpaidOrders->filter(fn (Order $o): bool => $o->resolvedRealPhone() !== null)->count();
        $receivableRatioPct = $actualOmzet > 0 ? round(($unpaidAmount / $actualOmzet) * 100, 1) : 0.0;

        // Pengeluaran & Pemasukan lain bulan ini
        $expenses = Schema::hasTable('expenses')
            ? Expense::whereYear('expense_date', $targetYear)->whereMonth('expense_date', $targetMonth)->get()
            : collect();
        $totalExpenses = (int) $expenses->sum('amount');

        $otherIncome = Schema::hasTable('incomes')
            ? (int) Income::whereYear('income_date', $targetYear)->whereMonth('income_date', $targetMonth)->sum('amount')
            : 0;

        // Pisahkan biaya air tangki (variabel) vs biaya operasional tetap
        $tankExpenseCategories = ['air_tangki', 'beli_air', 'pembelian_air', 'produksi'];
        $tankExpensesInMonth = (int) $expenses->filter(function (Expense $e) use ($tankExpenseCategories): bool {
            $cat = mb_strtolower((string) $e->category);
            $desc = mb_strtolower((string) $e->description);

            return in_array($cat, $tankExpenseCategories, true)
                || str_contains($cat, 'air')
                || str_contains($desc, 'tangki');
        })->sum('amount');

        $fixedOpExpenses = max(0, $totalExpenses - $tankExpensesInMonth);

        // Hitung biaya air rata-rata per galon (dari pengisian tangki bulan ini atau historis)
        $waterCostPerGallon = 0;
        if ($tankExpensesInMonth > 0 && $actualGallons > 0) {
            $waterCostPerGallon = (int) round($tankExpensesInMonth / $actualGallons);
        } elseif (Schema::hasTable('tank_refills')) {
            $totalRefillCost = (int) TankRefill::query()->sum('cost');
            $totalRefillCount = (int) TankRefill::query()->count();
            if ($totalRefillCost > 0 && $totalRefillCount > 0) {
                $avgCostPerTank = $totalRefillCost / $totalRefillCount;
                $waterCostPerGallon = (int) round($avgCostPerTank / 350);
            }
        }
        if ($waterCostPerGallon <= 0) {
            $waterCostPerGallon = 1600;
        }

        $courierWagePerGallon = (int) Setting::getValue('courier_wage_per_gallon', 1000);
        $variableCostPerGallon = $waterCostPerGallon + $courierWagePerGallon;
        $marginPerGallon = max(500, $avgPricePerGallon - $variableCostPerGallon);

        // Estimasi biaya operasional tetap bulanan (minimal Rp 500.000 jika belum ada catatan pengeluaran)
        $fixedCostBase = $fixedOpExpenses;
        $actualNetProfit = ($actualOmzet + $otherIncome) - $totalExpenses;

        // BEP & Target Laba
        $profitTarget = (int) Setting::getValue('monthly_profit_target', 3000000);
        $bepGallons = $fixedCostBase > 0 ? (int) ceil($fixedCostBase / $marginPerGallon) : 0;
        $bepPerDay = $bepGallons > 0 ? (int) ceil($bepGallons / $daysInMonth) : 0;

        $targetGallons = (int) ceil(($fixedCostBase + $profitTarget) / $marginPerGallon);
        $targetPerDay = $daysInMonth > 0 ? round($targetGallons / $daysInMonth, 1) : 0;
        $progressPct = $targetGallons > 0 ? min(100, (int) round(($actualGallons / $targetGallons) * 100)) : 100;
        $gallonGap = max(0, $targetGallons - $actualGallons);
        $gallonSurplus = max(0, $actualGallons - $targetGallons);
        $neededPerRemainingDay = ($remainingDays > 0 && $gallonGap > 0)
            ? (int) ceil($gallonGap / $remainingDays)
            : 0;

        // Perbandingan dengan bulan sebelumnya
        $prevOrders = Order::query()
            ->where('status', '!=', 'dibatalkan')
            ->whereYear('created_at', $prevYear)
            ->whereMonth('created_at', $prevMonth)
            ->get();
        $prevGallons = (int) $prevOrders->sum('quantity');
        $prevOmzet = (int) $prevOrders->sum('total');
        $prevExpenses = Schema::hasTable('expenses')
            ? (int) Expense::whereYear('expense_date', $prevYear)->whereMonth('expense_date', $prevMonth)->sum('amount')
            : 0;

        $gallonGrowthPct = $prevGallons > 0
            ? round((($actualGallons - $prevGallons) / $prevGallons) * 100, 1)
            : null;
        $omzetGrowthPct = $prevOmzet > 0
            ? round((($actualOmzet - $prevOmzet) / $prevOmzet) * 100, 1)
            : null;

        // Top 3 wilayah terlaris bulan ini
        $topAreas = $orders
            ->groupBy(fn (Order $o): string => trim((string) $o->service_area) ?: 'Wilayah Lainnya')
            ->map(fn ($grp, string $area): array => [
                'area' => $area,
                'gallons' => (int) $grp->sum('quantity'),
                'orders' => $grp->count(),
            ])
            ->sortByDesc('gallons')
            ->take(3)
            ->values()
            ->all();

        // Pengeluaran terbesar (non-tangki)
        $topExpenseGroup = $expenses
            ->groupBy(fn (Expense $e): string => (string) $e->category)
            ->map(fn ($grp, string $cat): array => [
                'category' => Expense::CATEGORIES[$cat] ?? ucfirst(str_replace('_', ' ', $cat)),
                'amount' => (int) $grp->sum('amount'),
            ])
            ->sortByDesc('amount')
            ->first();

        // Susun rekomendasi keputusan singkat & konkret (maks 4 poin)
        $recommendations = [];

        if ($gallonGap > 0) {
            $detailTarget = $isCurrentMonth
                ? "Kurang {$gallonGap} galon lagi (~{$neededPerRemainingDay} galon/hari di sisa {$remainingDays} hari) untuk mencapai target laba Rp ".number_format($profitTarget, 0, ',', '.').'.'
                : "Penjualan bulan ini masih kurang {$gallonGap} galon dari target {$targetGallons} galon. Jadikan patokan minimal ".(int) ceil($targetPerDay).' galon/hari di bulan berikutnya.';

            $recommendations[] = [
                'tone' => 'warning',
                'title' => 'Kejar Target Penjualan Galon',
                'text' => $detailTarget,
                'action_label' => 'Lihat Pelanggan',
                'action_url' => route('admin.customers.index'),
            ];
        } else {
            $recommendations[] = [
                'tone' => 'success',
                'title' => 'Target Laba Tercapai',
                'text' => "Penjualan {$actualGallons} galon sudah melampaui target {$targetGallons} galon (+{$gallonSurplus} galon). Pertahankan ritme pengantaran rutin.",
                'action_label' => 'Lihat Pesanan',
                'action_url' => route('admin.orders.index', ['month' => $targetMonth, 'year' => $targetYear]),
            ];
        }

        if ($unpaidAmount > 0) {
            $waHint = $unpaidWithWaCount > 0
                ? "{$unpaidWithWaCount} pesanan bisa langsung ditagih lewat tombol Tagih WA."
                : 'Catat pelunasan di menu Kas Harian / Pesanan saat pembayaran diterima.';
            $recommendations[] = [
                'tone' => $receivableRatioPct >= 15 ? 'danger' : 'info',
                'title' => 'Fokus Penagihan Piutang (Rp '.number_format($unpaidAmount, 0, ',', '.').')',
                'text' => "Ada {$unpaidCount} pesanan belum lunas ({$receivableRatioPct}% dari omzet bulan ini). {$waHint}",
                'action_label' => 'Buka Piutang',
                'action_url' => route('admin.orders.index', ['status' => 'belum_lunas']),
            ];
        }

        if ($topExpenseGroup && $topExpenseGroup['amount'] > 0) {
            $recommendations[] = [
                'tone' => 'info',
                'title' => 'Pantau Biaya Terbesar: '.$topExpenseGroup['category'],
                'text' => 'Pengeluaran terbesar bulan ini mencapai Rp '.number_format($topExpenseGroup['amount'], 0, ',', '.').' dari total pengeluaran Rp '.number_format($totalExpenses, 0, ',', '.').'.',
                'action_label' => 'Cek Pengeluaran',
                'action_url' => route('admin.expenses.index'),
            ];
        }

        $namedTopAreas = collect($topAreas)->filter(fn (array $a): bool => $a['area'] !== 'Wilayah Lainnya');
        if ($namedTopAreas->isNotEmpty()) {
            $topAreaNames = $namedTopAreas->map(fn (array $a): string => "{$a['area']} ({$a['gallons']} galon)")->implode(', ');
            $recommendations[] = [
                'tone' => 'neutral',
                'title' => 'Wilayah Penyumbang Utama',
                'text' => "Penjualan tertinggi berasal dari {$topAreaNames}. Prioritaskan stok & jadwal antar di area ini.",
                'action_label' => 'Menu Pengantar',
                'action_url' => route('admin.couriers.index'),
            ];
        } elseif ($gallonGrowthPct !== null) {
            $isGrowing = $gallonGrowthPct >= 0;
            $recommendations[] = [
                'tone' => $isGrowing ? 'success' : 'warning',
                'title' => $isGrowing ? 'Tren Penjualan Naik (+'.number_format($gallonGrowthPct, 1, ',', '.').'%)' : 'Tren Penjualan Turun ('.number_format($gallonGrowthPct, 1, ',', '.').'%)',
                'text' => 'Terjual '.number_format($actualGallons, 0, ',', '.').' galon dibanding '.number_format($prevGallons, 0, ',', '.').' galon pada '.($monthNames[$prevMonth] ?? $prevMonth).' '.$prevYear.'.',
                'action_label' => 'Lihat Tren',
                'action_url' => route('admin.reports.index', ['tab' => 'yearly', 'year' => $targetYear]),
            ];
        }

        return [
            'month' => $targetMonth,
            'year' => $targetYear,
            'period_label' => ($monthNames[$targetMonth] ?? $targetMonth).' '.$targetYear,
            'prev_period_label' => ($monthNames[$prevMonth] ?? $prevMonth).' '.$prevYear,
            'days_in_month' => $daysInMonth,
            'is_current_month' => $isCurrentMonth,
            'remaining_days' => $remainingDays,
            'actual_gallons' => $actualGallons,
            'actual_orders' => $actualOrdersCount,
            'actual_omzet' => $actualOmzet,
            'other_income' => $otherIncome,
            'total_expenses' => $totalExpenses,
            'tank_expenses' => $tankExpensesInMonth,
            'fixed_op_expenses' => $fixedCostBase,
            'actual_net_profit' => $actualNetProfit,
            'avg_price_per_gallon' => $avgPricePerGallon,
            'water_cost_per_gallon' => $waterCostPerGallon,
            'courier_wage_per_gallon' => $courierWagePerGallon,
            'variable_cost_per_gallon' => $variableCostPerGallon,
            'margin_per_gallon' => $marginPerGallon,
            'profit_target' => $profitTarget,
            'bep_gallons' => $bepGallons,
            'bep_per_day' => $bepPerDay,
            'target_gallons' => $targetGallons,
            'target_per_day' => $targetPerDay,
            'progress_pct' => $progressPct,
            'gallon_gap' => $gallonGap,
            'gallon_surplus' => $gallonSurplus,
            'needed_per_remaining_day' => $neededPerRemainingDay,
            'prev_gallons' => $prevGallons,
            'prev_omzet' => $prevOmzet,
            'prev_expenses' => $prevExpenses,
            'gallon_growth_pct' => $gallonGrowthPct,
            'omzet_growth_pct' => $omzetGrowthPct,
            'unpaid_amount' => $unpaidAmount,
            'unpaid_count' => $unpaidCount,
            'unpaid_with_wa_count' => $unpaidWithWaCount,
            'receivable_ratio_pct' => $receivableRatioPct,
            'top_areas' => $topAreas,
            'recommendations' => array_slice($recommendations, 0, 4),
        ];
    }

    /**
     * Hitung rata-rata hasil galon, omzet, margin, durasi, dan biaya air per 1 tangki untuk halaman Laporan.
     *
     * @return array<string, mixed>
     */
    protected function buildTankYieldSummary(int $selectedYear, ?int $selectedMonth): array
    {
        $empty = [
            'has_data' => false,
            'total_refills' => 0,
            'completed_refills' => 0,
            'avg_gallons_per_tank' => 0.0,
            'avg_revenue_per_tank' => 0,
            'avg_cost_per_tank' => 0,
            'avg_margin_per_tank' => 0,
            'avg_days_per_tank' => 0.0,
            'avg_cost_per_gallon' => 0,
            'avg_yield_percent' => 0.0,
        ];

        if (! Schema::hasTable('tank_refills')) {
            return $empty;
        }

        $allRefills = TankRefill::query()
            ->orderBy('refill_date', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        if ($allRefills->isEmpty()) {
            return $empty;
        }

        $todayStr = now()->toDateString();
        $countAll = $allRefills->count();
        $cycles = [];

        foreach ($allRefills as $idx => $refill) {
            $startCarbon = $refill->refill_date instanceof Carbon
                ? $refill->refill_date->copy()->startOfDay()
                : Carbon::parse((string) $refill->refill_date)->startOfDay();

            if ((int) $startCarbon->year !== $selectedYear) {
                continue;
            }
            if ($selectedMonth !== null && (int) $startCarbon->month !== $selectedMonth) {
                continue;
            }

            $nextRefill = ($idx + 1 < $countAll) ? $allRefills[$idx + 1] : null;
            $isOngoing = $nextRefill === null;

            if ($nextRefill !== null) {
                $nextCarbon = $nextRefill->refill_date instanceof Carbon
                    ? $nextRefill->refill_date->copy()->startOfDay()
                    : Carbon::parse((string) $nextRefill->refill_date)->startOfDay();
                $endCarbon = $nextCarbon->copy()->subDay();
                if ($endCarbon->lt($startCarbon)) {
                    $endCarbon = $startCarbon->copy();
                }
            } else {
                $todayCarbon = Carbon::parse($todayStr)->startOfDay();
                $endCarbon = $todayCarbon->lt($startCarbon) ? $startCarbon->copy() : $todayCarbon;
            }

            $durationDays = max(1, (int) $startCarbon->diffInDays($endCarbon) + 1);

            $orderStats = Order::query()
                ->whereNotIn('status', ['dibatalkan', 'menunggu_konfirmasi'])
                ->whereDate('created_at', '>=', $startCarbon->toDateString())
                ->whereDate('created_at', '<=', $endCarbon->toDateString())
                ->selectRaw('COALESCE(SUM(quantity), 0) as total_gallons, COALESCE(SUM(total), 0) as total_revenue')
                ->first();

            $cycles[] = [
                'is_ongoing' => $isOngoing,
                'duration_days' => $durationDays,
                'total_gallons' => (int) ($orderStats->total_gallons ?? 0),
                'total_revenue' => (int) ($orderStats->total_revenue ?? 0),
                'cost' => (int) $refill->cost,
                'theoretical_gallons' => $refill->theoreticalGallons(),
                'tank_units' => max(1, (int) round(((int) $refill->tank_volume_liters) / 8000)),
            ];
        }

        if (empty($cycles)) {
            return $empty;
        }

        $completed = array_values(array_filter($cycles, fn (array $c): bool => ! $c['is_ongoing']));
        $base = ! empty($completed) ? $completed : $cycles;
        $baseTankUnits = max(1, array_sum(array_column($base, 'tank_units')));

        $sumGallons = array_sum(array_column($base, 'total_gallons'));
        $sumRevenue = array_sum(array_column($base, 'total_revenue'));
        $sumCost = array_sum(array_column($base, 'cost'));
        $sumDays = array_sum(array_column($base, 'duration_days'));
        $sumTheoretical = array_sum(array_column($base, 'theoretical_gallons'));

        $avgRevenue = (int) round($sumRevenue / $baseTankUnits);
        $avgCost = (int) round($sumCost / $baseTankUnits);

        return [
            'has_data' => true,
            'total_refills' => count($cycles),
            'completed_refills' => count($completed),
            'avg_gallons_per_tank' => round($sumGallons / $baseTankUnits, 1),
            'avg_revenue_per_tank' => $avgRevenue,
            'avg_cost_per_tank' => $avgCost,
            'avg_margin_per_tank' => $avgRevenue - $avgCost,
            'avg_days_per_tank' => round($sumDays / $baseTankUnits, 1),
            'avg_cost_per_gallon' => ($sumGallons > 0 && $sumCost > 0) ? (int) round($sumCost / $sumGallons) : 0,
            'avg_yield_percent' => $sumTheoretical > 0 ? round(($sumGallons / $sumTheoretical) * 100, 1) : 0.0,
        ];
    }
}
