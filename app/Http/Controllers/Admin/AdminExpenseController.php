<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\DailyCashClosure;
use App\Models\Expense;
use App\Models\Income;
use App\Models\Order;
use App\Models\TankRefill;
use App\Support\AdminBootstrap;
use App\Support\ChartFormatter;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminExpenseController extends Controller
{
    /**
     * Halaman manajemen Pengeluaran dengan KPI, filter bulanan & tahunan,
     * grafik kategori dan tabel riwayat pengeluaran.
     */
    public function index(Request $request): View
    {
        AdminBootstrap::ensureCatalogAndSettings();

        // Parameter filter bulan & tahun & rentang tanggal
        $currentMonth = (int) now()->month;
        $currentYear = (int) now()->year;

        // Persistensi filter: jika navigasi langsung dari sidebar/menu lain tanpa query param, ambil dari session terakhir
        $isDirectMenuNavigation = ! $request->has('year')
            && ! $request->has('month')
            && ! $request->has('tab')
            && ! $request->has('q')
            && ! $request->has('date_from') && ! $request->has('date_to');

        if ($request->has('reset_filter')) {
            $request->session()->forget(['expense_selected_year', 'expense_selected_month', 'expense_active_tab']);
        }

        if ($request->has('year')) {
            $rawYear = (int) $request->query('year');
            $selectedYear = ($rawYear >= 2020 && $rawYear <= $currentYear + 2) ? $rawYear : $currentYear;
            $request->session()->put('expense_selected_year', $selectedYear);
        } elseif ($isDirectMenuNavigation && $request->session()->has('expense_selected_year')) {
            $selectedYear = (int) $request->session()->get('expense_selected_year', $currentYear);
            if ($selectedYear < 2020 || $selectedYear > $currentYear + 2) {
                $selectedYear = $currentYear;
            }
        } else {
            $selectedYear = $currentYear;
        }

        if ($request->has('month')) {
            $rawMonth = (string) $request->query('month');
            if ($rawMonth === 'all') {
                $selectedMonth = 'all';
                $request->session()->put('expense_selected_month', 'all');
            } else {
                $intMonth = (int) $rawMonth;
                $selectedMonth = ($intMonth >= 1 && $intMonth <= 12) ? $intMonth : $currentMonth;
                $request->session()->put('expense_selected_month', $selectedMonth);
            }
        } elseif ($isDirectMenuNavigation && $request->session()->has('expense_selected_month')) {
            $savedMonth = $request->session()->get('expense_selected_month');
            $selectedMonth = ($savedMonth === 'all') ? 'all' : (int) $savedMonth;
        } else {
            $selectedMonth = $currentMonth;
        }

        if ($request->has('tab')) {
            $rawTab = (string) $request->query('tab');
            $activeTab = in_array($rawTab, ['pengeluaran', 'pemasukan', 'semua'], true) ? $rawTab : 'pengeluaran';
            $request->session()->put('expense_active_tab', $activeTab);
        } elseif ($isDirectMenuNavigation && $request->session()->has('expense_active_tab')) {
            $savedTab = (string) $request->session()->get('expense_active_tab');
            $activeTab = in_array($savedTab, ['pengeluaran', 'pemasukan', 'semua'], true) ? $savedTab : 'pengeluaran';
        } else {
            $activeTab = 'pengeluaran';
        }

        // Filter rentang tanggal kustom (misal: 1 Nov 2026 - 3 Nov 2026 atau 2 Des 2026 - 2 Des 2026)
        $rawDateFrom = trim((string) $request->query('date_from', ''));
        $rawDateTo = trim((string) $request->query('date_to', ''));
        $dateFrom = null;
        $dateTo = null;
        $isCustomDate = false;

        if ($rawDateFrom !== '' && $rawDateTo !== '') {
            try {
                $fromC = Carbon::parse($rawDateFrom)->startOfDay();
                $toC = Carbon::parse($rawDateTo)->endOfDay();
                if ($fromC->gt($toC)) {
                    $temp = $fromC;
                    $fromC = $toC;
                    $toC = $temp;
                }
                $dateFrom = $fromC->toDateString();
                $dateTo = $toC->toDateString();
                $isCustomDate = true;
                $selectedYear = (int) $fromC->year;
                $selectedMonth = ((int) $fromC->month === (int) $toC->month) ? (int) $fromC->month : 'all';
            } catch (\Throwable) {
                $isCustomDate = false;
            }
        }

        // Parameter pencarian kata kunci, kategori, dan metode pembayaran
        $search = trim((string) $request->query('q', ''));
        $numericSearch = preg_replace('/[^0-9]/', '', $search);
        $categoryFilter = trim((string) $request->query('category', ''));
        $paymentMethodFilter = strtolower(trim((string) $request->query('payment_method', '')));
        if (! in_array($paymentMethodFilter, ['tunai', 'transfer'], true)) {
            $paymentMethodFilter = '';
        }

        // Query Pengeluaran sesuai filter
        $expensesQuery = Expense::query();
        if ($isCustomDate) {
            $expensesQuery->whereDate('expense_date', '>=', $dateFrom)
                ->whereDate('expense_date', '<=', $dateTo);
        } else {
            if ($selectedYear) {
                $expensesQuery->whereYear('expense_date', $selectedYear);
            }
            if ($selectedMonth !== 'all' && $selectedMonth >= 1 && $selectedMonth <= 12) {
                $expensesQuery->whereMonth('expense_date', $selectedMonth);
            }
        }
        if ($categoryFilter !== '') {
            $expensesQuery->where('category', $categoryFilter);
        }
        if ($paymentMethodFilter !== '') {
            if ($paymentMethodFilter === 'tunai') {
                $expensesQuery->where(function ($q): void {
                    $q->where('payment_method', 'tunai')->orWhereNull('payment_method')->orWhere('payment_method', '');
                });
            } else {
                $expensesQuery->where('payment_method', $paymentMethodFilter);
            }
        }
        if ($search !== '') {
            $searchLower = mb_strtolower($search);
            $matchedExpenseCats = [];
            foreach (Expense::CATEGORIES as $catKey => $catLabel) {
                if (str_contains(mb_strtolower($catKey), $searchLower) || str_contains(mb_strtolower($catLabel), $searchLower)) {
                    $matchedExpenseCats[] = $catKey;
                }
            }

            $expensesQuery->where(function ($q) use ($search, $numericSearch, $matchedExpenseCats): void {
                $q->where('description', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%")
                    ->orWhere('payment_method', 'like', "%{$search}%");
                if (! empty($matchedExpenseCats)) {
                    $q->orWhereIn('category', $matchedExpenseCats);
                }
                if ($numericSearch !== '' && is_numeric($numericSearch)) {
                    $q->orWhere('amount', (int) $numericSearch);
                }
            });
        }

        $expenses = (clone $expensesQuery)
            ->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->get();

        $totalExpenses = (int) $expenses->sum('amount');
        $expenseCashTotal = (int) $expenses->filter(fn ($e) => strtolower((string) $e->payment_method) === 'tunai')->sum('amount');
        $expenseTransferTotal = (int) $expenses->filter(fn ($e) => strtolower((string) $e->payment_method) === 'transfer')->sum('amount');

        // Query Penjualan (Pemasukan Galon) sesuai filter
        $salesQuery = Order::query()->where('status', '!=', 'dibatalkan');
        if ($isCustomDate) {
            $salesQuery->whereDate('created_at', '>=', $dateFrom)
                ->whereDate('created_at', '<=', $dateTo);
        } else {
            if ($selectedYear) {
                $salesQuery->whereYear('created_at', $selectedYear);
            }
            if ($selectedMonth !== 'all' && $selectedMonth >= 1 && $selectedMonth <= 12) {
                $salesQuery->whereMonth('created_at', $selectedMonth);
            }
        }
        $totalSales = (int) $salesQuery->sum('total');

        // Query Pemasukan Lain Selain Galon (jual galon bekas, jasa antar pihak lain, donasi, dll.)
        $incomesQuery = Income::query();
        if ($isCustomDate) {
            $incomesQuery->whereDate('income_date', '>=', $dateFrom)
                ->whereDate('income_date', '<=', $dateTo);
        } else {
            if ($selectedYear) {
                $incomesQuery->whereYear('income_date', $selectedYear);
            }
            if ($selectedMonth !== 'all' && $selectedMonth >= 1 && $selectedMonth <= 12) {
                $incomesQuery->whereMonth('income_date', $selectedMonth);
            }
        }
        if ($categoryFilter !== '') {
            $incomesQuery->where('category', $categoryFilter);
        }
        if ($paymentMethodFilter !== '') {
            if ($paymentMethodFilter === 'tunai') {
                $incomesQuery->where(function ($q): void {
                    $q->where('payment_method', 'tunai')->orWhereNull('payment_method')->orWhere('payment_method', '');
                });
            } else {
                $incomesQuery->where('payment_method', $paymentMethodFilter);
            }
        }
        if ($search !== '') {
            $searchLower = mb_strtolower($search);
            $matchedIncomeCats = [];
            foreach (Income::CATEGORIES as $catKey => $catLabel) {
                if (str_contains(mb_strtolower($catKey), $searchLower) || str_contains(mb_strtolower($catLabel), $searchLower)) {
                    $matchedIncomeCats[] = $catKey;
                }
            }

            $incomesQuery->where(function ($q) use ($search, $numericSearch, $matchedIncomeCats): void {
                $q->where('description', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%")
                    ->orWhere('payment_method', 'like', "%{$search}%");
                if (! empty($matchedIncomeCats)) {
                    $q->orWhereIn('category', $matchedIncomeCats);
                }
                if ($numericSearch !== '' && is_numeric($numericSearch)) {
                    $q->orWhere('amount', (int) $numericSearch);
                }
            });
        }
        $incomes = (clone $incomesQuery)
            ->orderByDesc('income_date')
            ->orderByDesc('id')
            ->get();
        $totalOtherIncome = (int) $incomes->sum('amount');
        $incomeCashTotal = (int) $incomes->filter(fn ($i) => strtolower((string) $i->payment_method) === 'tunai')->sum('amount');
        $incomeTransferTotal = (int) $incomes->filter(fn ($i) => strtolower((string) $i->payment_method) === 'transfer')->sum('amount');

        // Total Pemasukan = Penjualan Galon + Pemasukan Lain
        $totalIncome = $totalSales + $totalOtherIncome;

        // Laba Kotor / Arus Kas Bersih = Total Pemasukan - Total Pengeluaran
        $grossProfit = $totalIncome - $totalExpenses;

        $primaryCategories = Expense::PRIMARY_CATEGORIES;
        foreach (Expense::query()->distinct()->pluck('category') as $existingExpCat) {
            $ec = trim((string) $existingExpCat);
            if ($ec !== '' && $ec !== 'lainnya' && ! isset($primaryCategories[$ec])) {
                $primaryCategories[$ec] = Expense::CATEGORIES[$ec] ?? ucwords(str_replace('_', ' ', $ec));
            }
        }

        // Pengeluaran per Kategori (Dijabarkan secara spesifik sesuai data transaksi nyata)
        $catTotals = [];
        $catCounts = [];
        $catLabels = [];

        foreach ($expenses as $exp) {
            $catKey = (string) ($exp->category ?: 'lainnya');
            $desc = strtolower((string) $exp->description);

            // Penjabaran spesifik untuk pos pengeluaran
            if (str_contains($desc, 'gaji') || $catKey === 'gaji') {
                $catKey = 'gaji';
                $catLabels[$catKey] = 'Gaji & Upah Karyawan';
            } elseif (str_contains($desc, 'bon') || str_contains($desc, 'kasbon') || $catKey === 'kasbon') {
                $catKey = 'kasbon';
                $catLabels[$catKey] = 'Kasbon Karyawan (Bon Pak Eko)';
            } elseif (str_contains($desc, 'marketing') || str_contains($desc, 'promosi') || $catKey === 'marketing') {
                $catKey = 'marketing';
                $catLabels[$catKey] = 'Beban Marketing & Promosi';
            } elseif (str_contains($desc, 'tangki') || str_contains($desc, 'tanki') || $catKey === 'isi_ulang_tangki' || $catKey === 'stok_air') {
                $catKey = 'isi_ulang_tangki';
                $catLabels[$catKey] = 'Isi Ulang Air Tangki';
            } elseif (str_contains($desc, 'bbm') || str_contains($desc, 'bensin') || str_contains($desc, 'solar') || $catKey === 'bensin') {
                $catKey = 'bensin';
                $catLabels[$catKey] = 'Bahan Bakar & BBM';
            } elseif (str_contains($desc, 'jersey') || str_contains($desc, 'seragam') || $catKey === 'seragam') {
                $catKey = 'seragam';
                $catLabels[$catKey] = 'Seragam & Perlengkapan Tim';
            } elseif (str_contains($desc, 'troli') || str_contains($desc, 'trolley') || $catKey === 'peralatan') {
                $catKey = 'peralatan';
                $catLabels[$catKey] = 'Peralatan & Perlengkapan Depot';
            } elseif (str_contains($desc, 'fee') || str_contains($desc, 'komisi') || $catKey === 'fee_agen') {
                $catKey = 'fee_agen';
                $catLabels[$catKey] = 'Fee & Komisi Agen';
            } elseif (str_contains($desc, 'segel') || str_contains($desc, 'tutup') || str_contains($desc, 'plastik') || str_contains($desc, 'sabun') || str_contains($desc, 'bahan') || in_array($catKey, ['bahan_dan_kemasan', 'bahan_baku'], true)) {
                $catKey = 'bahan_dan_kemasan';
                $catLabels[$catKey] = 'Bahan & Kemasan (Tutup, Segel, Plastik)';
            } elseif (str_contains($desc, 'motor') || str_contains($desc, 'oli') || str_contains($desc, 'ban') || str_contains($desc, 'bengkel') || str_contains($desc, 'pompa ban') || str_contains($desc, 'perbaikan') || $catKey === 'servis_kendaraan') {
                $catKey = 'servis_kendaraan';
                $catLabels[$catKey] = 'Servis & Perawatan Motor';
            } elseif (str_contains($desc, 'konsumsi') || str_contains($desc, 'makan') || $catKey === 'konsumsi') {
                $catKey = 'konsumsi';
                $catLabels[$catKey] = 'Konsumsi & Uang Makan';
            } elseif (str_contains($desc, 'air bening') || $catKey === 'stok_air') {
                $catKey = 'stok_air';
                $catLabels[$catKey] = 'Pembelian Air Galon Tambahan';
            } elseif (str_contains($desc, 'buku') || str_contains($desc, 'atk') || $catKey === 'atk') {
                $catKey = 'atk';
                $catLabels[$catKey] = 'ATK & Administrasi';
            } elseif (str_contains($desc, 'perawatan') || $catKey === 'perawatan_alat') {
                $catKey = 'perawatan_alat';
                $catLabels[$catKey] = 'Perawatan Mesin & Alat Depot';
            } elseif (! empty($exp->description)) {
                $cleanDesc = trim((string) $exp->description);
                $catKey = 'desc_'.Str::slug($cleanDesc, '_');
                $catLabels[$catKey] = ucwords($cleanDesc);
            } else {
                $catLabels[$catKey] = Expense::CATEGORIES[$catKey] ?? 'Pengeluaran Lainnya';
            }

            $catTotals[$catKey] = ($catTotals[$catKey] ?? 0) + (int) $exp->amount;
            $catCounts[$catKey] = ($catCounts[$catKey] ?? 0) + 1;
        }

        // Urutkan dari nominal terbesar ke terkecil
        arsort($catTotals);

        $categoryBreakdown = [];
        $maxCatAmount = ! empty($catTotals) ? max($catTotals) : 0;

        foreach ($catTotals as $k => $amount) {
            $categoryBreakdown[$k] = [
                'key' => $k,
                'label' => $catLabels[$k] ?? (Expense::CATEGORIES[$k] ?? ucfirst(str_replace('_', ' ', $k))),
                'amount' => $amount,
                'count' => (int) ($catCounts[$k] ?? 0),
                'share_pct' => ($totalExpenses > 0) ? round(($amount / $totalExpenses) * 100, 1) : 0,
                'percentage' => ($maxCatAmount > 0) ? round(($amount / $maxCatAmount) * 100, 1) : 0,
            ];
        }

        // Jika periode kosong (belum ada pengeluaran), tampilkan kategori dasar dengan 0
        if (empty($categoryBreakdown)) {
            foreach (['isi_ulang_tangki', 'bensin', 'gaji', 'bahan_dan_kemasan', 'servis_kendaraan'] as $defKey) {
                $categoryBreakdown[$defKey] = [
                    'key' => $defKey,
                    'label' => Expense::CATEGORIES[$defKey] ?? ucfirst(str_replace('_', ' ', $defKey)),
                    'amount' => 0,
                    'count' => 0,
                    'share_pct' => 0,
                    'percentage' => 0,
                ];
            }
        }

        // Pemasukan Lain per Kategori
        $incomeCategoryBreakdown = [];
        $primaryIncomeCategories = Income::PRIMARY_CATEGORIES;
        foreach (Income::query()->distinct()->pluck('category') as $existingIncCat) {
            $ic = trim((string) $existingIncCat);
            if ($ic !== '' && $ic !== 'lainnya' && ! isset($primaryIncomeCategories[$ic])) {
                $primaryIncomeCategories[$ic] = Income::CATEGORIES[$ic] ?? ucwords(str_replace('_', ' ', $ic));
            }
        }
        $maxIncomeCatAmount = 0;

        foreach ($primaryIncomeCategories as $key => $label) {
            $matchedIncomes = $incomes->filter(function ($inc) use ($key) {
                if ($inc->category === $key) {
                    return true;
                }
                $mapped = match ($inc->category) {
                    'galon_kosong' => 'jual_galon_bekas',
                    'cuci_toren', 'dispenser_pompa' => 'jasa_antar',
                    'tutup_segel', 'tisu_galon', 'aksesoris' => 'penjualan_aksesoris',
                    default => '',
                };

                return $mapped === $key;
            });
            $amount = (int) $matchedIncomes->sum('amount');

            if ($amount > $maxIncomeCatAmount) {
                $maxIncomeCatAmount = $amount;
            }

            $incomeCategoryBreakdown[$key] = [
                'key' => $key,
                'label' => $label,
                'amount' => $amount,
                'count' => $matchedIncomes->count(),
                'share_pct' => ($totalOtherIncome > 0) ? round(($amount / $totalOtherIncome) * 100, 1) : 0,
                'percentage' => 0,
            ];
        }

        // Hitung persentase untuk visual bar pemasukan
        foreach ($incomeCategoryBreakdown as $k => $v) {
            $incomeCategoryBreakdown[$k]['percentage'] = ($maxIncomeCatAmount > 0)
                ? round(($v['amount'] / $maxIncomeCatAmount) * 100, 1)
                : 0;
        }

        // Opsi Dropdown Filter
        $monthNames = [
            'all' => 'Semua Bulan (Tahunan)',
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];

        $availableYears = ChartFormatter::availableYears($selectedYear);

        if ($isCustomDate) {
            $fromFormatted = Carbon::parse($dateFrom)->translatedFormat('d M Y');
            $toFormatted = Carbon::parse($dateTo)->translatedFormat('d M Y');
            if ($dateFrom === $dateTo) {
                $periodLabel = $fromFormatted;
                $periodWord = $fromFormatted;
            } else {
                $periodLabel = "{$fromFormatted} – {$toFormatted}";
                $periodWord = "{$fromFormatted} – {$toFormatted}";
            }
        } else {
            $periodLabel = ($selectedMonth === 'all')
                ? "Tahun {$selectedYear}"
                : ($monthNames[$selectedMonth] ?? 'Bulan')." {$selectedYear}";
            $periodWord = $periodLabel;
        }

        return view('admin.expenses.index', [
            'expenses' => $expenses,
            'totalExpenses' => $totalExpenses,
            'expenseCashTotal' => $expenseCashTotal,
            'expenseTransferTotal' => $expenseTransferTotal,
            'totalSales' => $totalSales,
            'incomes' => $incomes,
            'totalOtherIncome' => $totalOtherIncome,
            'incomeCashTotal' => $incomeCashTotal,
            'incomeTransferTotal' => $incomeTransferTotal,
            'totalIncome' => $totalIncome,
            'grossProfit' => $grossProfit,
            'categoryBreakdown' => $categoryBreakdown,
            'incomeCategoryBreakdown' => $incomeCategoryBreakdown,
            'selectedMonth' => $selectedMonth,
            'selectedYear' => $selectedYear,
            'monthNames' => $monthNames,
            'availableYears' => $availableYears,
            'periodLabel' => $periodLabel,
            'periodWord' => $periodWord,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'isCustomDate' => $isCustomDate,
            'categories' => $primaryCategories,
            'incomeCategories' => $primaryIncomeCategories,
            'categoryFilter' => $categoryFilter,
            'paymentMethodFilter' => $paymentMethodFilter,
            'activeTab' => $activeTab,
        ]);
    }

    /**
     * Ekspor CSV / Excel rekap Pengeluaran & Pemasukan sesuai filter aktif.
     */
    public function export(Request $request): StreamedResponse
    {
        $currentMonth = (int) now()->month;
        $currentYear = (int) now()->year;

        $selectedYear = (int) $request->query('year', $currentYear);
        if ($selectedYear < 2020 || $selectedYear > $currentYear + 2) {
            $selectedYear = $currentYear;
        }

        $rawMonth = (string) $request->query('month', (string) $currentMonth);
        $selectedMonth = ($rawMonth === 'all' || $rawMonth === '') ? 'all' : (int) $rawMonth;
        $activeTab = in_array((string) $request->query('tab', 'pengeluaran'), ['pengeluaran', 'pemasukan', 'semua'], true)
            ? (string) $request->query('tab', 'pengeluaran')
            : 'pengeluaran';

        $rawDateFrom = trim((string) $request->query('date_from', ''));
        $rawDateTo = trim((string) $request->query('date_to', ''));
        $isCustomDate = false;
        $dateFrom = null;
        $dateTo = null;
        if ($rawDateFrom !== '' && $rawDateTo !== '') {
            try {
                $fromC = Carbon::parse($rawDateFrom)->startOfDay();
                $toC = Carbon::parse($rawDateTo)->endOfDay();
                if ($fromC->gt($toC)) {
                    [$fromC, $toC] = [$toC, $fromC];
                }
                $dateFrom = $fromC->toDateString();
                $dateTo = $toC->toDateString();
                $isCustomDate = true;
            } catch (\Throwable) {
                $isCustomDate = false;
            }
        }

        $search = trim((string) $request->query('q', ''));
        $numericSearch = preg_replace('/[^0-9]/', '', $search);
        $categoryFilter = trim((string) $request->query('category', ''));
        $paymentMethodFilter = strtolower(trim((string) $request->query('payment_method', '')));
        if (! in_array($paymentMethodFilter, ['tunai', 'transfer'], true)) {
            $paymentMethodFilter = '';
        }

        $rows = collect();

        if (in_array($activeTab, ['pengeluaran', 'semua'], true)) {
            $eq = Expense::query();
            if ($isCustomDate) {
                $eq->whereDate('expense_date', '>=', $dateFrom)->whereDate('expense_date', '<=', $dateTo);
            } else {
                $eq->whereYear('expense_date', $selectedYear);
                if ($selectedMonth !== 'all' && $selectedMonth >= 1 && $selectedMonth <= 12) {
                    $eq->whereMonth('expense_date', $selectedMonth);
                }
            }
            if ($categoryFilter !== '') {
                $eq->where('category', $categoryFilter);
            }
            if ($paymentMethodFilter !== '') {
                if ($paymentMethodFilter === 'tunai') {
                    $eq->where(function ($q): void {
                        $q->where('payment_method', 'tunai')->orWhereNull('payment_method')->orWhere('payment_method', '');
                    });
                } else {
                    $eq->where('payment_method', $paymentMethodFilter);
                }
            }
            if ($search !== '') {
                $eq->where(function ($q) use ($search, $numericSearch): void {
                    $q->where('description', 'like', "%{$search}%")
                        ->orWhere('category', 'like', "%{$search}%")
                        ->orWhere('payment_method', 'like', "%{$search}%");
                    if ($numericSearch !== '' && is_numeric($numericSearch)) {
                        $q->orWhere('amount', (int) $numericSearch);
                    }
                });
            }

            foreach ($eq->orderByDesc('expense_date')->orderByDesc('id')->get() as $exp) {
                $rows->push([
                    'sort_date' => $exp->expense_date ? $exp->expense_date->format('Y-m-d') : '',
                    'date' => $exp->expense_date ? $exp->expense_date->format('d/m/Y') : '-',
                    'type' => 'Pengeluaran',
                    'category' => $exp->categoryLabel(),
                    'description' => $exp->description,
                    'method' => $exp->paymentMethodLabel(),
                    'amount' => (int) $exp->amount,
                    'created_by' => $exp->created_by ?: '-',
                ]);
            }
        }

        if (in_array($activeTab, ['pemasukan', 'semua'], true)) {
            $iq = Income::query();
            if ($isCustomDate) {
                $iq->whereDate('income_date', '>=', $dateFrom)->whereDate('income_date', '<=', $dateTo);
            } else {
                $iq->whereYear('income_date', $selectedYear);
                if ($selectedMonth !== 'all' && $selectedMonth >= 1 && $selectedMonth <= 12) {
                    $iq->whereMonth('income_date', $selectedMonth);
                }
            }
            if ($categoryFilter !== '') {
                $iq->where('category', $categoryFilter);
            }
            if ($paymentMethodFilter !== '') {
                if ($paymentMethodFilter === 'tunai') {
                    $iq->where(function ($q): void {
                        $q->where('payment_method', 'tunai')->orWhereNull('payment_method')->orWhere('payment_method', '');
                    });
                } else {
                    $iq->where('payment_method', $paymentMethodFilter);
                }
            }
            if ($search !== '') {
                $iq->where(function ($q) use ($search, $numericSearch): void {
                    $q->where('description', 'like', "%{$search}%")
                        ->orWhere('category', 'like', "%{$search}%")
                        ->orWhere('payment_method', 'like', "%{$search}%");
                    if ($numericSearch !== '' && is_numeric($numericSearch)) {
                        $q->orWhere('amount', (int) $numericSearch);
                    }
                });
            }

            foreach ($iq->orderByDesc('income_date')->orderByDesc('id')->get() as $inc) {
                $rows->push([
                    'sort_date' => $inc->income_date ? $inc->income_date->format('Y-m-d') : '',
                    'date' => $inc->income_date ? $inc->income_date->format('d/m/Y') : '-',
                    'type' => 'Pemasukan Lain',
                    'category' => $inc->categoryLabel(),
                    'description' => $inc->description,
                    'method' => $inc->paymentMethodLabel(),
                    'amount' => (int) $inc->amount,
                    'created_by' => $inc->created_by ?: '-',
                ]);
            }
        }

        $sorted = $rows->sortByDesc('sort_date')->values();
        $fileName = 'toya-'.$activeTab.'-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($sorted): void {
            $handle = fopen('php://output', 'w');
            if (! $handle) {
                return;
            }
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['No', 'Tanggal', 'Jenis', 'Kategori', 'Keterangan', 'Metode Bayar', 'Nominal (Rp)', 'Dicatat Oleh'], ';');

            foreach ($sorted as $idx => $row) {
                fputcsv($handle, [
                    $idx + 1,
                    $row['date'],
                    $row['type'],
                    $row['category'],
                    $row['description'],
                    $row['method'],
                    $row['amount'],
                    $row['created_by'],
                ], ';');
            }
            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Memproses kategori baru jika user memilih opsi "+ Tambah kategori baru...".
     */
    private function normalizeCustomCategory(Request $request): void
    {
        if ((string) $request->input('category') === '__custom__') {
            $request->validate([
                'custom_category' => ['required', 'string', 'min:2', 'max:50'],
            ], [
                'custom_category.required' => 'Tuliskan nama kategori baru agar jelas peruntukannya.',
                'custom_category.min' => 'Nama kategori baru minimal 2 karakter.',
            ]);

            $slug = Str::slug(trim((string) $request->input('custom_category')), '_');
            $slug = substr($slug !== '' ? $slug : 'kategori_khusus', 0, 50);
            $request->merge(['category' => $slug]);
        }
    }

    /**
     * Menyimpan data pengeluaran operasional baru.
     */
    public function store(Request $request): RedirectResponse
    {
        // Normalisasi nominal: jika user mengetik "150.000", "150,000", atau "Rp 150.000", ubah menjadi angka bulat murni
        if ($request->filled('amount')) {
            $cleaned = (int) preg_replace('/[^\d]/', '', (string) $request->input('amount'));
            $request->merge(['amount' => $cleaned]);
        }

        $this->normalizeCustomCategory($request);

        $data = $request->validate([
            'expense_date' => ['required', 'date'],
            'category' => ['required', 'string', 'max:50'],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'payment_method' => ['nullable', 'string', 'in:tunai,transfer'],
            'receipt_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
        ], [
            'expense_date.required' => 'Tanggal pengeluaran wajib diisi.',
            'category.required' => 'Pilih kategori pengeluaran.',
            'description.required' => 'Keterangan pengeluaran wajib diisi.',
            'amount.required' => 'Nominal pengeluaran wajib diisi.',
            'amount.min' => 'Nominal pengeluaran minimal Rp 1.',
        ]);

        if (DailyCashClosure::isDateClosedAndLocked($data['expense_date']) && ! Auth::user()?->isAdmin()) {
            return back()->with('error', 'Kas harian untuk tanggal '.Carbon::parse($data['expense_date'])->format('d/m/Y').' telah ditutup dan dikunci. Perubahan transaksi pada tanggal ini hanya dapat dilakukan oleh Admin.');
        }

        $receiptPath = null;
        if ($request->hasFile('receipt_file')) {
            $file = $request->file('receipt_file');
            $ext = $file->getClientOriginalExtension() ?: 'jpg';
            $filename = 'nota-'.now()->format('Ymd-His').'-'.substr(bin2hex(random_bytes(4)), 0, 8).'.'.$ext;
            $receiptPath = $file->storeAs('receipts', $filename, 'public');
        }

        $adminName = Auth::user()?->name ?? 'Admin';

        $expense = Expense::create([
            'expense_date' => $data['expense_date'],
            'category' => $data['category'],
            'description' => $data['description'],
            'amount' => (int) $data['amount'],
            'payment_method' => $data['payment_method'] ?? 'tunai',
            'receipt_path' => $receiptPath,
            'created_by' => $adminName,
            'is_imported' => false,
        ]);

        $this->syncTankRefillFromExpense($expense, $adminName);

        ActivityLog::record(
            'pengeluaran',
            'Catat Pengeluaran',
            "Mencatat pengeluaran [{$expense->categoryLabel()}] Rp ".number_format($expense->amount, 0, ',', '.')." ({$expense->description}) oleh {$adminName}."
        );

        return redirect()->route('admin.expenses.index')->with('success', 'Catatan pengeluaran berhasil disimpan.');
    }

    /**
     * Memperbarui data catatan pengeluaran.
     */
    public function update(Request $request, Expense $expense): RedirectResponse
    {
        if ($request->filled('amount')) {
            $cleaned = (int) preg_replace('/[^\d]/', '', (string) $request->input('amount'));
            $request->merge(['amount' => $cleaned]);
        }

        $this->normalizeCustomCategory($request);

        $data = $request->validate([
            'expense_date' => ['required', 'date'],
            'category' => ['required', 'string', 'max:50'],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'payment_method' => ['nullable', 'string', 'in:tunai,transfer'],
            'receipt_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
        ], [
            'expense_date.required' => 'Tanggal pengeluaran wajib diisi.',
            'category.required' => 'Pilih kategori pengeluaran.',
            'description.required' => 'Keterangan pengeluaran wajib diisi.',
            'amount.required' => 'Nominal pengeluaran wajib diisi.',
        ]);

        if (DailyCashClosure::isDateClosedAndLocked($expense->expense_date) && ! Auth::user()?->isAdmin()) {
            return back()->with('error', 'Kas harian untuk tanggal '.$expense->expense_date->format('d/m/Y').' telah ditutup dan dikunci. Perubahan transaksi pada tanggal ini hanya dapat dilakukan oleh Admin.');
        }

        $receiptPath = $expense->receipt_path;
        if ($request->hasFile('receipt_file')) {
            if ($expense->receipt_path && Storage::disk('public')->exists($expense->receipt_path)) {
                Storage::disk('public')->delete($expense->receipt_path);
            }
            $file = $request->file('receipt_file');
            $ext = $file->getClientOriginalExtension() ?: 'jpg';
            $filename = 'pengeluaran-'.now()->format('Ymd-His').'-'.substr(bin2hex(random_bytes(4)), 0, 8).'.'.$ext;
            $receiptPath = $file->storeAs('expenses', $filename, 'public');
        }

        $expense->update([
            'expense_date' => $data['expense_date'],
            'category' => $data['category'],
            'description' => $data['description'],
            'amount' => (int) $data['amount'],
            'payment_method' => $data['payment_method'] ?? 'tunai',
            'receipt_path' => $receiptPath,
        ]);

        $adminName = Auth::user()?->name ?? 'Admin';
        $this->syncTankRefillFromExpense($expense, $adminName);

        ActivityLog::record(
            'pengeluaran',
            'Ubah Pengeluaran',
            "Memperbarui pengeluaran #{$expense->id} [{$expense->categoryLabel()}] Rp ".number_format($expense->amount, 0, ',', '.')." ({$expense->description}) oleh {$adminName}."
        );

        return redirect()->route('admin.expenses.index')->with('success', 'Catatan pengeluaran berhasil diperbarui.');
    }

    /**
     * Upload nota / bukti pembayaran pengeluaran.
     */
    public function uploadReceipt(Request $request, Expense $expense): RedirectResponse
    {
        $request->validate([
            'receipt_file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
        ], [
            'receipt_file.required' => 'Pilih file nota / bukti terlebih dahulu.',
        ]);

        if ($expense->receipt_path && Storage::disk('public')->exists($expense->receipt_path)) {
            Storage::disk('public')->delete($expense->receipt_path);
        }

        $file = $request->file('receipt_file');
        $ext = $file->getClientOriginalExtension() ?: 'jpg';
        $filename = 'pengeluaran-'.now()->format('Ymd-His').'-'.substr(bin2hex(random_bytes(4)), 0, 8).'.'.$ext;
        $receiptPath = $file->storeAs('expenses', $filename, 'public');

        $expense->update(['receipt_path' => $receiptPath]);

        return redirect()->route('admin.expenses.index')->with('success', 'Foto nota berhasil diunggah.');
    }

    /**
     * Memperbarui data pemasukan lain.
     */
    public function updateIncome(Request $request, Income $income): RedirectResponse
    {
        if ($request->filled('amount')) {
            $cleaned = (int) preg_replace('/[^\d]/', '', (string) $request->input('amount'));
            $request->merge(['amount' => $cleaned]);
        }

        $this->normalizeCustomCategory($request);

        $data = $request->validate([
            'income_date' => ['required', 'date'],
            'category' => ['required', 'string', 'max:50'],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'payment_method' => ['nullable', 'string', 'in:tunai,transfer'],
            'receipt_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
        ]);

        if (DailyCashClosure::isDateClosedAndLocked($income->income_date) && ! Auth::user()?->isAdmin()) {
            return back()->with('error', 'Kas harian untuk tanggal '.$income->income_date->format('d/m/Y').' telah ditutup dan dikunci.');
        }

        $receiptPath = $income->receipt_path;
        if ($request->hasFile('receipt_file')) {
            if ($income->receipt_path && Storage::disk('public')->exists($income->receipt_path)) {
                Storage::disk('public')->delete($income->receipt_path);
            }
            $file = $request->file('receipt_file');
            $ext = $file->getClientOriginalExtension() ?: 'jpg';
            $filename = 'pemasukan-'.now()->format('Ymd-His').'-'.substr(bin2hex(random_bytes(4)), 0, 8).'.'.$ext;
            $receiptPath = $file->storeAs('incomes', $filename, 'public');
        }

        $income->update([
            'income_date' => $data['income_date'],
            'category' => $data['category'],
            'description' => $data['description'],
            'amount' => (int) $data['amount'],
            'payment_method' => $data['payment_method'] ?? 'tunai',
            'receipt_path' => $receiptPath,
        ]);

        return redirect()->route('admin.expenses.index', ['tab' => 'pemasukan'])->with('success', 'Pemasukan lain berhasil diperbarui.');
    }

    /**
     * Upload nota / bukti pemasukan lain.
     */
    public function uploadReceiptIncome(Request $request, Income $income): RedirectResponse
    {
        $request->validate([
            'receipt_file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
        ]);

        if ($income->receipt_path && Storage::disk('public')->exists($income->receipt_path)) {
            Storage::disk('public')->delete($income->receipt_path);
        }

        $file = $request->file('receipt_file');
        $ext = $file->getClientOriginalExtension() ?: 'jpg';
        $filename = 'pemasukan-'.now()->format('Ymd-His').'-'.substr(bin2hex(random_bytes(4)), 0, 8).'.'.$ext;
        $receiptPath = $file->storeAs('incomes', $filename, 'public');

        $income->update(['receipt_path' => $receiptPath]);

        return redirect()->route('admin.expenses.index', ['tab' => 'pemasukan'])->with('success', 'Foto nota pemasukan berhasil diunggah.');
    }

    /**
     * Menghapus catatan pengeluaran.
     */
    public function destroy(Expense $expense): RedirectResponse
    {
        if (DailyCashClosure::isDateClosedAndLocked($expense->expense_date) && ! Auth::user()?->isAdmin()) {
            return back()->with('error', 'Kas harian untuk tanggal '.$expense->expense_date->format('d/m/Y').' telah ditutup dan dikunci. Perubahan transaksi pada tanggal ini hanya dapat dilakukan oleh Admin.');
        }

        $desc = $expense->description;
        $amount = (int) $expense->amount;
        $cat = $expense->categoryLabel();

        if ($expense->receipt_path && Storage::disk('public')->exists($expense->receipt_path)) {
            Storage::disk('public')->delete($expense->receipt_path);
        }

        if ($expense->exists) {
            if (Schema::hasTable('tank_refills')) {
                TankRefill::where('expense_id', $expense->id)->delete();
            }
            $expense->delete();
        }

        $adminName = Auth::user()?->name ?? 'Admin';
        ActivityLog::record(
            'pengeluaran',
            'Hapus Pengeluaran',
            "Menghapus pengeluaran [{$cat}] Rp ".number_format($amount, 0, ',', '.')." ({$desc}) oleh {$adminName}."
        );

        return redirect()->route('admin.expenses.index')->with('success', 'Catatan pengeluaran berhasil dihapus.');
    }

    /**
     * Sinkronisasi otomatis pengeluaran kategori isi ulang tangki ke Monitoring Tangki.
     */
    protected function syncTankRefillFromExpense(Expense $expense, string $recordedBy): void
    {
        if (! Schema::hasTable('tank_refills')) {
            return;
        }

        $descLower = mb_strtolower((string) $expense->description);
        $isTankExpense = $expense->category === 'isi_ulang_tangki'
            || str_contains($descLower, 'tangki')
            || str_contains($descLower, 'tanki');

        $linkedRefill = TankRefill::where('expense_id', $expense->id)->first();

        if (! $isTankExpense) {
            if ($linkedRefill) {
                $linkedRefill->delete();
            }

            return;
        }

        $dateStr = $expense->expense_date instanceof Carbon
            ? $expense->expense_date->toDateString()
            : Carbon::parse((string) $expense->expense_date)->toDateString();
        $amount = (int) $expense->amount;
        $inferredUnits = ($amount >= 1000000 && $amount % 550000 === 0)
            ? (int) ($amount / 550000)
            : 1;

        if ($linkedRefill) {
            $linkedRefill->update([
                'refill_date' => $dateStr,
                'cost' => $amount,
                'notes' => (string) $expense->description,
            ]);

            return;
        }

        $duplicateExists = TankRefill::query()
            ->whereDate('refill_date', $dateStr)
            ->where('cost', $amount)
            ->exists();

        if ($duplicateExists) {
            return;
        }

        TankRefill::create([
            'refill_date' => $dateStr,
            'tank_volume_liters' => $inferredUnits * 8000,
            'cost' => $amount,
            'supplier_name' => null,
            'notes' => (string) $expense->description,
            'expense_id' => $expense->id,
            'recorded_by' => $recordedBy,
        ]);
    }

    /**
     * Menyimpan data pemasukan lain selain dari galon (misal: tutup & segel, tisu galon, cuci toren, dll.).
     */
    public function storeIncome(Request $request): RedirectResponse
    {
        // Normalisasi nominal: jika user mengetik "150.000", "150,000", atau "Rp 150.000", ubah menjadi angka bulat murni
        if ($request->filled('amount')) {
            $cleaned = (int) preg_replace('/[^\d]/', '', (string) $request->input('amount'));
            $request->merge(['amount' => $cleaned]);
        }

        $this->normalizeCustomCategory($request);

        $data = $request->validate([
            'income_date' => ['required', 'date'],
            'category' => ['required', 'string', 'max:50'],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'payment_method' => ['nullable', 'string', 'in:tunai,transfer'],
            'receipt_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
        ], [
            'income_date.required' => 'Tanggal pemasukan wajib diisi.',
            'category.required' => 'Pilih kategori pemasukan.',
            'description.required' => 'Keterangan pemasukan wajib diisi.',
            'amount.required' => 'Nominal pemasukan wajib diisi.',
            'amount.min' => 'Nominal pemasukan minimal Rp 1.',
        ]);

        if (DailyCashClosure::isDateClosedAndLocked($data['income_date']) && ! Auth::user()?->isAdmin()) {
            return back()->with('error', 'Kas harian untuk tanggal '.Carbon::parse($data['income_date'])->format('d/m/Y').' telah ditutup dan dikunci. Perubahan transaksi pada tanggal ini hanya dapat dilakukan oleh Admin.');
        }

        $receiptPath = null;
        if ($request->hasFile('receipt_file')) {
            $file = $request->file('receipt_file');
            $ext = $file->getClientOriginalExtension() ?: 'jpg';
            $filename = 'pemasukan-'.now()->format('Ymd-His').'-'.substr(bin2hex(random_bytes(4)), 0, 8).'.'.$ext;
            $receiptPath = $file->storeAs('incomes', $filename, 'public');
        }

        $adminName = Auth::user()?->name ?? 'Admin';

        $income = Income::create([
            'income_date' => $data['income_date'],
            'category' => $data['category'],
            'description' => $data['description'],
            'amount' => (int) $data['amount'],
            'payment_method' => $data['payment_method'] ?? 'tunai',
            'receipt_path' => $receiptPath,
            'created_by' => $adminName,
            'is_imported' => false,
        ]);

        ActivityLog::record(
            'keuangan',
            'Catat Pemasukan Lain',
            "Mencatat pemasukan lain [{$income->categoryLabel()}] Rp ".number_format($income->amount, 0, ',', '.')." ({$income->description}) oleh {$adminName}."
        );

        return redirect()->route('admin.expenses.index')->with('success', 'Catatan pemasukan lain berhasil disimpan.');
    }

    /**
     * Menghapus catatan pemasukan lain.
     */
    public function destroyIncome(Income $income): RedirectResponse
    {
        $user = Auth::user();
        if ($user && method_exists($user, 'isManager') && $user->isManager()) {
            return back()->with('error', 'Akun Manager hanya memiliki akses baca saja.');
        }

        if (DailyCashClosure::isDateClosedAndLocked($income->income_date) && ! $user?->isAdmin()) {
            return back()->with('error', 'Kas harian untuk tanggal '.$income->income_date->format('d/m/Y').' telah ditutup dan dikunci. Perubahan transaksi pada tanggal ini hanya dapat dilakukan oleh Admin.');
        }

        $desc = $income->description;
        $amount = (int) $income->amount;
        $cat = $income->categoryLabel();

        if ($income->receipt_path && Storage::disk('public')->exists($income->receipt_path)) {
            Storage::disk('public')->delete($income->receipt_path);
        }

        if ($income->exists) {
            $income->delete();
        }

        $adminName = $user?->name ?? 'Admin';
        ActivityLog::record(
            'keuangan',
            'Hapus Pemasukan Lain',
            "Menghapus pemasukan [{$cat}] Rp ".number_format($amount, 0, ',', '.')." ({$desc}) oleh {$adminName}."
        );

        return redirect()->route('admin.expenses.index')->with('success', 'Catatan pemasukan lain berhasil dihapus.');
    }
}
