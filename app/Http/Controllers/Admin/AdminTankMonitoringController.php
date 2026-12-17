<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Expense;
use App\Models\Order;
use App\Models\TankRefill;
use App\Support\ChartFormatter;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class AdminTankMonitoringController extends Controller
{
    public function index(Request $request): View
    {
        // Jika tabel tank_refills masih kosong, otomatis sinkronkan dari riwayat pengeluaran tangki yang sudah ada
        if (Schema::hasTable('tank_refills') && TankRefill::count() === 0 && Schema::hasTable('expenses')) {
            $this->importTankRefillsFromExpenses();
        }

        $currentYear = (int) now()->year;
        $rawYear = (int) $request->query('year', 0);
        $selectedYear = ($rawYear >= 2020 && $rawYear <= $currentYear + 2) ? $rawYear : null;

        $rawMonth = (int) $request->query('month', 0);
        $selectedMonth = ($rawMonth >= 1 && $rawMonth <= 12) ? $rawMonth : null;

        // Ambil seluruh pengisian tangki berurutan kronologis agar batas siklus (tgl isi berikutnya) selalu akurat lintas bulan
        $allRefills = TankRefill::query()
            ->orderBy('refill_date', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $todayStr = now()->toDateString();
        $cycles = [];
        $countAll = $allRefills->count();

        foreach ($allRefills as $idx => $refill) {
            $startCarbon = $refill->refill_date instanceof Carbon
                ? $refill->refill_date->copy()->startOfDay()
                : Carbon::parse((string) $refill->refill_date)->startOfDay();
            $startDateStr = $startCarbon->toDateString();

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
                $nextDateStr = $nextCarbon->toDateString();
            } else {
                $todayCarbon = Carbon::parse($todayStr)->startOfDay();
                $endCarbon = $todayCarbon->lt($startCarbon) ? $startCarbon->copy() : $todayCarbon;
                $nextDateStr = null;
            }

            $endDateStr = $endCarbon->toDateString();
            $durationDays = max(1, (int) $startCarbon->diffInDays($endCarbon) + 1);

            // Filter periode tampilan jika dipilih tahun/bulan
            if ($selectedYear !== null && (int) $startCarbon->year !== $selectedYear) {
                continue;
            }
            if ($selectedMonth !== null && (int) $startCarbon->month !== $selectedMonth) {
                continue;
            }

            $orderStats = Order::query()
                ->where('status', '!=', 'dibatalkan')
                ->whereDate('created_at', '>=', $startDateStr)
                ->whereDate('created_at', '<=', $endDateStr)
                ->selectRaw('COUNT(*) as total_orders, COALESCE(SUM(quantity), 0) as total_gallons, COALESCE(SUM(qty_isi_ulang), 0) as total_isi_ulang, COALESCE(SUM(qty_galon_baru), 0) as total_galon_baru, COALESCE(SUM(total), 0) as total_revenue')
                ->first();

            $totalOrders = (int) ($orderStats->total_orders ?? 0);
            $totalGallons = (int) ($orderStats->total_gallons ?? 0);
            $totalIsiUlang = (int) ($orderStats->total_isi_ulang ?? 0);
            $totalGalonBaru = (int) ($orderStats->total_galon_baru ?? 0);
            $totalRevenue = (int) ($orderStats->total_revenue ?? 0);

            $estimatedLiters = $totalGallons * TankRefill::LITERS_PER_GALLON;
            $theoreticalGallons = $refill->theoreticalGallons();
            $tankUnits = max(1, (int) round(((int) $refill->tank_volume_liters) / 8000));
            $gallonsPerTank = round($totalGallons / $tankUnits, 1);
            $yieldPercent = $theoreticalGallons > 0
                ? round(($totalGallons / $theoreticalGallons) * 100, 1)
                : 0.0;
            $costPerGallon = ($totalGallons > 0 && $refill->cost > 0)
                ? (int) round($refill->cost / $totalGallons)
                : 0;
            $grossMargin = $totalRevenue - (int) $refill->cost;
            $avgGallonsPerDay = round($totalGallons / $durationDays, 1);

            $cycles[] = [
                'refill' => $refill,
                'sequence' => $idx + 1,
                'tank_units' => $tankUnits,
                'gallons_per_tank' => $gallonsPerTank,
                'start_date' => $startDateStr,
                'end_date' => $endDateStr,
                'next_refill_date' => $nextDateStr,
                'start_label' => $startCarbon->translatedFormat('d M Y'),
                'end_label' => $endCarbon->translatedFormat('d M Y'),
                'next_label' => $nextDateStr ? Carbon::parse($nextDateStr)->translatedFormat('d M Y') : null,
                'duration_days' => $durationDays,
                'is_ongoing' => $isOngoing,
                'total_orders' => $totalOrders,
                'total_gallons' => $totalGallons,
                'total_isi_ulang' => $totalIsiUlang,
                'total_galon_baru' => $totalGalonBaru,
                'total_revenue' => $totalRevenue,
                'estimated_liters' => $estimatedLiters,
                'theoretical_gallons' => $theoreticalGallons,
                'yield_percent' => $yieldPercent,
                'cost_per_gallon' => $costPerGallon,
                'gross_margin' => $grossMargin,
                'avg_gallons_per_day' => $avgGallonsPerDay,
            ];
        }

        // Urutkan tampilan terbaru di paling atas
        $cycles = array_reverse($cycles);

        $totalRefillsCount = count($cycles);
        $totalGallonsProduced = array_sum(array_column($cycles, 'total_gallons'));
        $totalRefillCost = array_sum(array_map(fn (array $c): int => (int) $c['refill']->cost, $cycles));
        $totalRevenueFromCycles = array_sum(array_column($cycles, 'total_revenue'));
        $avgGallonsPerTank = $totalRefillsCount > 0 ? round($totalGallonsProduced / $totalRefillsCount, 1) : 0.0;
        $avgCostPerGallon = ($totalGallonsProduced > 0 && $totalRefillCost > 0)
            ? (int) round($totalRefillCost / $totalGallonsProduced)
            : 0;

        // Hitung berapa banyak pengeluaran tangki yang belum ditarik
        $unsyncedExpensesCount = $this->countUnsyncedTankExpenses();

        // Bangun data Pivot (Per Bulan & Per Supplier) + Grand Total
        $pivotByMonth = $this->buildPivotRows($cycles, function (array $c): array {
            $refillDate = $c['refill']->refill_date instanceof Carbon
                ? $c['refill']->refill_date
                : Carbon::parse((string) $c['refill']->refill_date);

            return [
                'key' => $refillDate->format('Y-m'),
                'label' => $refillDate->translatedFormat('F Y'),
                'sort_key' => $refillDate->format('Y-m'),
            ];
        }, true);

        $pivotBySupplier = $this->buildPivotRows($cycles, function (array $c): array {
            $supplier = trim((string) ($c['refill']->supplier_name ?? ''));
            $label = $supplier !== '' ? $supplier : 'Tanpa Supplier';

            return [
                'key' => mb_strtolower($label),
                'label' => $label,
                'sort_key' => mb_strtolower($label),
            ];
        }, false);

        $totalVolumeAll = array_sum(array_map(fn (array $c): int => (int) $c['refill']->tank_volume_liters, $cycles));
        $totalTheoreticalAll = array_sum(array_column($cycles, 'theoretical_gallons'));
        $totalDaysAll = array_sum(array_column($cycles, 'duration_days'));

        // Hitung rerata akurat 1 tangki penuh (basis 8.000 L) berdasarkan siklus yang sudah selesai
        $completedCycles = array_values(array_filter($cycles, fn (array $c): bool => ! $c['is_ongoing']));
        $avgSourceCycles = ! empty($completedCycles) ? $completedCycles : $cycles;
        $avgSourceCount = count($avgSourceCycles);
        $avgSourceTankUnits = max(1, array_sum(array_column($avgSourceCycles, 'tank_units')));
        $avgSourceGallons = array_sum(array_column($avgSourceCycles, 'total_gallons'));
        $avgSourceDays = array_sum(array_column($avgSourceCycles, 'duration_days'));
        $avgSourceRevenue = array_sum(array_column($avgSourceCycles, 'total_revenue'));
        $avgSourceCost = array_sum(array_map(fn (array $c): int => (int) $c['refill']->cost, $avgSourceCycles));
        $avgSourceTheoretical = array_sum(array_column($avgSourceCycles, 'theoretical_gallons'));

        $avgGallonsPerFullTank = $avgSourceCount > 0 ? round($avgSourceGallons / $avgSourceTankUnits, 1) : 0.0;
        $avgDaysPerFullTank = $avgSourceCount > 0 ? round($avgSourceDays / $avgSourceTankUnits, 1) : 0.0;
        $avgRevenuePerFullTank = $avgSourceCount > 0 ? (int) round($avgSourceRevenue / $avgSourceTankUnits) : 0;
        $avgCostPerGallonFullTank = ($avgSourceGallons > 0 && $avgSourceCost > 0) ? (int) round($avgSourceCost / $avgSourceGallons) : 0;
        $avgYieldFullTank = $avgSourceTheoretical > 0 ? round(($avgSourceGallons / $avgSourceTheoretical) * 100, 1) : 0.0;

        $pivotGrandTotal = [
            'refills_count' => $totalRefillsCount,
            'completed_count' => count($completedCycles),
            'total_volume' => $totalVolumeAll,
            'total_gallons' => $totalGallonsProduced,
            'avg_gallons_per_tank' => $avgGallonsPerFullTank,
            'avg_duration_days' => $avgDaysPerFullTank,
            'avg_yield_percent' => $avgYieldFullTank,
            'total_cost' => $totalRefillCost,
            'total_revenue' => $totalRevenueFromCycles,
            'gross_margin' => $totalRevenueFromCycles - $totalRefillCost,
            'cost_per_gallon' => $avgCostPerGallonFullTank,
        ];

        return view('admin.tank-monitoring.index', [
            'cycles' => $cycles,
            'summary' => [
                'total_refills' => $totalRefillsCount,
                'completed_refills' => count($completedCycles),
                'total_gallons' => $totalGallonsProduced,
                'avg_gallons_per_tank' => $avgGallonsPerFullTank,
                'avg_days_per_tank' => $avgDaysPerFullTank,
                'avg_revenue_per_tank' => $avgRevenuePerFullTank,
                'avg_yield_percent' => $avgYieldFullTank,
                'total_cost' => $totalRefillCost,
                'total_revenue' => $totalRevenueFromCycles,
                'avg_cost_per_gallon' => $avgCostPerGallonFullTank,
            ],
            'pivotByMonth' => $pivotByMonth,
            'pivotBySupplier' => $pivotBySupplier,
            'pivotGrandTotal' => $pivotGrandTotal,
            'unsyncedExpensesCount' => $unsyncedExpensesCount,
            'selectedYear' => $selectedYear,
            'selectedMonth' => $selectedMonth,
            'monthOptions' => ChartFormatter::monthNames(),
            'availableYears' => ChartFormatter::availableYears((int) ($selectedYear ?? $currentYear)),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'refill_date' => ['required', 'date'],
            'tank_volume_liters' => ['required', 'integer', 'min:500', 'max:50000'],
            'cost' => ['required', 'integer', 'min:0', 'max:100000000'],
            'supplier_name' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:500'],
            'also_record_expense' => ['nullable', 'boolean'],
        ]);

        $adminName = Auth::user()?->name ?? 'Admin';
        $expenseId = null;

        if ($request->boolean('also_record_expense') && (int) $data['cost'] > 0 && Schema::hasTable('expenses')) {
            $desc = 'Isi ulang air tangki ('.number_format((int) $data['tank_volume_liters'], 0, ',', '.').' L)';
            if (! empty($data['supplier_name'])) {
                $desc .= ' — '.trim((string) $data['supplier_name']);
            }
            $expense = Expense::create([
                'expense_date' => $data['refill_date'],
                'category' => 'isi_ulang_tangki',
                'description' => $desc,
                'amount' => (int) $data['cost'],
                'payment_method' => 'tunai',
                'created_by' => $adminName,
            ]);
            $expenseId = $expense->id;
        }

        $refill = TankRefill::create([
            'refill_date' => $data['refill_date'],
            'tank_volume_liters' => (int) $data['tank_volume_liters'],
            'cost' => (int) $data['cost'],
            'supplier_name' => filled($data['supplier_name'] ?? null) ? trim((string) $data['supplier_name']) : null,
            'notes' => filled($data['notes'] ?? null) ? trim((string) $data['notes']) : null,
            'expense_id' => $expenseId,
            'recorded_by' => $adminName,
        ]);

        ActivityLog::record(
            'tangki',
            'Catat Pengisian Tangki',
            'Mencatat pengisian tangki air pada '.$refill->refill_date->format('d/m/Y').' ('.number_format($refill->tank_volume_liters, 0, ',', '.').' L, Rp '.number_format($refill->cost, 0, ',', '.').") oleh {$adminName}.",
            'TANK-'.$refill->id
        );

        return redirect()->route('admin.tank-monitoring.index')->with('success', 'Pengisian tangki tanggal '.$refill->refill_date->format('d/m/Y').' berhasil dicatat.');
    }

    public function update(Request $request, TankRefill $tankRefill): RedirectResponse
    {
        $data = $request->validate([
            'refill_date' => ['required', 'date'],
            'tank_volume_liters' => ['required', 'integer', 'min:500', 'max:50000'],
            'cost' => ['required', 'integer', 'min:0', 'max:100000000'],
            'supplier_name' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $adminName = Auth::user()?->name ?? 'Admin';
        $tankRefill->update([
            'refill_date' => $data['refill_date'],
            'tank_volume_liters' => (int) $data['tank_volume_liters'],
            'cost' => (int) $data['cost'],
            'supplier_name' => filled($data['supplier_name'] ?? null) ? trim((string) $data['supplier_name']) : null,
            'notes' => filled($data['notes'] ?? null) ? trim((string) $data['notes']) : null,
        ]);

        ActivityLog::record(
            'tangki',
            'Edit Pengisian Tangki',
            'Memperbarui catatan pengisian tangki #'.$tankRefill->id.' ('.$tankRefill->refill_date->format('d/m/Y').") oleh {$adminName}.",
            'TANK-'.$tankRefill->id
        );

        return redirect()->route('admin.tank-monitoring.index')->with('success', 'Data pengisian tangki berhasil diperbarui.');
    }

    public function destroy(TankRefill $tankRefill): RedirectResponse
    {
        $dateStr = $tankRefill->refill_date ? $tankRefill->refill_date->format('d/m/Y') : '-';
        $adminName = Auth::user()?->name ?? 'Admin';
        $refId = 'TANK-'.$tankRefill->id;

        $tankRefill->delete();

        ActivityLog::record(
            'tangki',
            'Hapus Pengisian Tangki',
            "Menghapus catatan pengisian tangki tanggal {$dateStr} oleh {$adminName}.",
            $refId
        );

        return redirect()->route('admin.tank-monitoring.index')->with('success', "Catatan pengisian tangki tanggal {$dateStr} berhasil dihapus.");
    }

    public function syncFromExpenses(): RedirectResponse
    {
        $imported = $this->importTankRefillsFromExpenses();

        if ($imported > 0) {
            return redirect()->route('admin.tank-monitoring.index')
                ->with('success', "Berhasil menarik {$imported} data pengisian tangki dari riwayat Pengeluaran.");
        }

        return redirect()->route('admin.tank-monitoring.index')
            ->with('success', 'Semua data pengeluaran air tangki sudah tersinkronisasi.');
    }

    protected function tankExpensesQuery()
    {
        return Expense::query()->where(function ($q): void {
            $q->where('category', 'isi_ulang_tangki')
                ->orWhere('description', 'like', '%tangki%')
                ->orWhere('description', 'like', '%tanki%');
        });
    }

    protected function existingRefillDateCostKeys(): array
    {
        return TankRefill::query()
            ->get(['refill_date', 'cost'])
            ->mapWithKeys(function (TankRefill $refill): array {
                $dateStr = $refill->refill_date instanceof Carbon
                    ? $refill->refill_date->toDateString()
                    : Carbon::parse((string) $refill->refill_date)->toDateString();

                return [$dateStr.'|'.(int) $refill->cost => true];
            })
            ->all();
    }

    protected function countUnsyncedTankExpenses(): int
    {
        if (! Schema::hasTable('expenses') || ! Schema::hasTable('tank_refills')) {
            return 0;
        }

        $linkedIds = TankRefill::whereNotNull('expense_id')->pluck('expense_id')->all();
        $existingKeys = $this->existingRefillDateCostKeys();

        $candidates = $this->tankExpensesQuery()
            ->when(! empty($linkedIds), fn ($q) => $q->whereNotIn('id', $linkedIds))
            ->get(['id', 'expense_date', 'amount']);

        $seenKeys = $existingKeys;
        $count = 0;
        foreach ($candidates as $exp) {
            $dateStr = $exp->expense_date instanceof Carbon
                ? $exp->expense_date->toDateString()
                : Carbon::parse((string) $exp->expense_date)->toDateString();
            $key = $dateStr.'|'.(int) $exp->amount;
            if (isset($seenKeys[$key])) {
                continue;
            }
            $seenKeys[$key] = true;
            $count++;
        }

        return $count;
    }

    protected function importTankRefillsFromExpenses(): int
    {
        if (! Schema::hasTable('expenses') || ! Schema::hasTable('tank_refills')) {
            return 0;
        }

        $linkedIds = TankRefill::whereNotNull('expense_id')->pluck('expense_id')->all();
        $seenKeys = $this->existingRefillDateCostKeys();
        $expenses = $this->tankExpensesQuery()
            ->when(! empty($linkedIds), fn ($q) => $q->whereNotIn('id', $linkedIds))
            ->orderBy('expense_date', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $count = 0;
        foreach ($expenses as $exp) {
            $dateStr = $exp->expense_date instanceof Carbon
                ? $exp->expense_date->toDateString()
                : Carbon::parse((string) $exp->expense_date)->toDateString();
            $key = $dateStr.'|'.(int) $exp->amount;
            if (isset($seenKeys[$key])) {
                continue;
            }
            $seenKeys[$key] = true;

            $expAmount = (int) $exp->amount;
            $inferredUnits = ($expAmount >= 1000000 && $expAmount % 550000 === 0)
                ? (int) ($expAmount / 550000)
                : 1;

            TankRefill::create([
                'refill_date' => $exp->expense_date,
                'tank_volume_liters' => $inferredUnits * 8000,
                'cost' => $expAmount,
                'supplier_name' => null,
                'notes' => (string) $exp->description,
                'expense_id' => $exp->id,
                'recorded_by' => (string) ($exp->recorded_by ?: 'Sinkron Pengeluaran'),
            ]);
            $count++;
        }

        return $count;
    }

    /**
     * @param  array<int, array<string, mixed>>  $cycles
     * @param  callable(array<string, mixed>): array{key: string, label: string, sort_key: string}  $groupResolver
     * @return array<int, array<string, mixed>>
     */
    protected function buildPivotRows(array $cycles, callable $groupResolver, bool $sortDescByKey): array
    {
        $groups = [];

        foreach ($cycles as $c) {
            $meta = $groupResolver($c);
            $key = $meta['key'];

            if (! isset($groups[$key])) {
                $groups[$key] = [
                    'key' => $key,
                    'label' => $meta['label'],
                    'sort_key' => $meta['sort_key'],
                    'cycles' => [],
                ];
            }

            $groups[$key]['cycles'][] = $c;
        }

        $rows = [];
        foreach ($groups as $g) {
            $items = $g['cycles'];
            $count = count($items);
            $totalVolume = array_sum(array_map(fn (array $c): int => (int) $c['refill']->tank_volume_liters, $items));
            $totalGallons = array_sum(array_column($items, 'total_gallons'));
            $totalCost = array_sum(array_map(fn (array $c): int => (int) $c['refill']->cost, $items));
            $totalRevenue = array_sum(array_column($items, 'total_revenue'));

            $completed = array_values(array_filter($items, fn (array $c): bool => ! $c['is_ongoing']));
            $avgBase = ! empty($completed) ? $completed : $items;
            $avgCount = count($avgBase);
            $avgTankUnits = max(1, array_sum(array_column($avgBase, 'tank_units')));
            $avgGallonsSum = array_sum(array_column($avgBase, 'total_gallons'));
            $avgDaysSum = array_sum(array_column($avgBase, 'duration_days'));
            $avgTheoreticalSum = array_sum(array_column($avgBase, 'theoretical_gallons'));
            $avgCostSum = array_sum(array_map(fn (array $c): int => (int) $c['refill']->cost, $avgBase));

            $rows[] = [
                'label' => $g['label'],
                'sort_key' => $g['sort_key'],
                'refills_count' => $count,
                'completed_count' => count($completed),
                'has_ongoing' => count($completed) < $count,
                'total_volume' => $totalVolume,
                'total_gallons' => $totalGallons,
                'avg_gallons_per_tank' => $avgCount > 0 ? round($avgGallonsSum / $avgTankUnits, 1) : 0.0,
                'avg_duration_days' => $avgCount > 0 ? round($avgDaysSum / $avgTankUnits, 1) : 0.0,
                'avg_yield_percent' => $avgTheoreticalSum > 0 ? round(($avgGallonsSum / $avgTheoreticalSum) * 100, 1) : 0.0,
                'total_cost' => $totalCost,
                'total_revenue' => $totalRevenue,
                'gross_margin' => $totalRevenue - $totalCost,
                'cost_per_gallon' => ($avgGallonsSum > 0 && $avgCostSum > 0) ? (int) round($avgCostSum / $avgGallonsSum) : 0,
            ];
        }

        usort($rows, function (array $a, array $b) use ($sortDescByKey): int {
            if ($sortDescByKey) {
                return strcmp((string) $b['sort_key'], (string) $a['sort_key']);
            }

            if ($a['refills_count'] !== $b['refills_count']) {
                return $b['refills_count'] <=> $a['refills_count'];
            }

            return strcmp((string) $a['label'], (string) $b['label']);
        });

        return $rows;
    }
}
