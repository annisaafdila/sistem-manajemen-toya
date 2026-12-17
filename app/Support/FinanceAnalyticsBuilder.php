<?php

namespace App\Support;

use App\Models\Customer;
use App\Models\InventoryItem;
use App\Models\Order;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class FinanceAnalyticsBuilder
{
    /**
     * Membangun ringkasan KPI tambahan, deteksi bulan kosong, dan analisis hari tersibuk.
     *
     * @param  array<int, array<string, mixed>>  $monthlyReport
     * @param  Collection<int, Order>  $yearOrders
     * @return array<string, mixed>
     */
    public static function buildSummaryInsights(
        int $selectedYear,
        ?int $selectedMonth,
        array $monthlyReport,
        Collection $yearOrders,
        int $yearlyRevenue,
        int $yearlyProfit
    ): array {
        $activeOrders = $selectedMonth !== null
            ? $yearOrders->filter(fn (Order $ord): bool => $ord->created_at && (int) $ord->created_at->month === $selectedMonth)
            : $yearOrders;

        $totalTransactions = $activeOrders->count();
        $scopeRevenue = (int) $activeOrders->sum('total');
        $activeCustomersCount = $activeOrders
            ->map(fn (Order $ord): string => self::customerKey($ord))
            ->filter(fn (string $key): bool => $key !== '')
            ->unique()
            ->count();

        $avgTransactionValue = $totalTransactions > 0 ? (int) round($scopeRevenue / $totalTransactions) : 0;
        $marginPct = $yearlyRevenue > 0 ? round(($yearlyProfit / $yearlyRevenue) * 100, 1) : 0.0;

        // Deteksi bulan kosong (0 omzet) di antara bulan pertama & terakhir yang aktif
        $activeMonthNumbers = [];
        foreach ($monthlyReport as $row) {
            if ((int) ($row['income'] ?? 0) > 0) {
                $activeMonthNumbers[] = (int) $row['month'];
            }
        }

        $gapMonths = [];
        if (count($activeMonthNumbers) >= 2) {
            $firstActive = min($activeMonthNumbers);
            $lastActive = max($activeMonthNumbers);
            foreach ($monthlyReport as $row) {
                $mNum = (int) $row['month'];
                if ($mNum > $firstActive && $mNum < $lastActive && (int) ($row['income'] ?? 0) === 0) {
                    $gapMonths[] = (string) $row['full_label'];
                }
            }
        }

        $gapMessage = null;
        $gapNoticeShort = null;
        if (! empty($gapMonths)) {
            $gapJoined = count($gapMonths) === 1 ? $gapMonths[0] : implode(' dan ', $gapMonths);
            $gapNoticeShort = "Data {$gapJoined} belum ada di file penjualan.";
            $gapMessage = 'Bulan '.implode(', ', $gapMonths)
                .' tercatat Rp 0 di antara bulan aktif. Periksa apakah data belum diinput/diimpor atau memang tidak ada penjualan.';
        }

        $firstActiveMonth = null;
        $latestActiveMonthData = null;
        foreach ($monthlyReport as $mRow) {
            if ((int) ($mRow['income'] ?? 0) > 0) {
                if ($firstActiveMonth === null) {
                    $firstActiveMonth = $mRow;
                }
                $latestActiveMonthData = $mRow;
            }
        }

        $growthNarrative = 'Omzet dan profit per bulan.';
        if ($firstActiveMonth && $latestActiveMonthData && $firstActiveMonth['month'] !== $latestActiveMonthData['month']) {
            $firstInc = (int) $firstActiveMonth['income'];
            $lastInc = (int) $latestActiveMonthData['income'];
            if ($firstInc > 0 && $lastInc > $firstInc) {
                $ratio = round($lastInc / $firstInc, 1);
                $ratioStr = str_replace('.', ',', (string) $ratio);
                $growthNarrative = "Omzet naik hampir {$ratioStr} kali lipat dari {$firstActiveMonth['full_label']} ke {$latestActiveMonthData['full_label']}.";
            } elseif ($firstInc > 0 && $lastInc < $firstInc) {
                $growthNarrative = "Omzet awal tercatat pada {$firstActiveMonth['full_label']} dan pesanan berlanjut sampai {$latestActiveMonthData['full_label']}.";
            } else {
                $growthNarrative = "Omzet stabil dari {$firstActiveMonth['full_label']} sampai {$latestActiveMonthData['full_label']}.";
            }
        } elseif ($firstActiveMonth) {
            $growthNarrative = "Penjualan tercatat pada bulan {$firstActiveMonth['full_label']}.";
        }

        // Bar chart Hari Paling Ramai (Senin=1 .. Minggu=7)
        $weekdayNames = [
            1 => ['short' => 'Sen', 'full' => 'Senin'],
            2 => ['short' => 'Sel', 'full' => 'Selasa'],
            3 => ['short' => 'Rab', 'full' => 'Rabu'],
            4 => ['short' => 'Kam', 'full' => 'Kamis'],
            5 => ['short' => 'Jum', 'full' => 'Jumat'],
            6 => ['short' => 'Sab', 'full' => 'Sabtu'],
            7 => ['short' => 'Min', 'full' => 'Minggu'],
        ];

        $weekdays = [];
        foreach ($weekdayNames as $isoDay => $meta) {
            $weekdays[$isoDay] = [
                'day' => $isoDay,
                'short' => $meta['short'],
                'full' => $meta['full'],
                'revenue' => 0,
                'gallons' => 0,
                'orders' => 0,
                'pct' => 0,
                'compact' => 'Rp 0',
                'is_busiest' => false,
                'is_quietest' => false,
            ];
        }

        foreach ($activeOrders as $ord) {
            $dt = $ord->created_at ?? now();
            $isoDay = (int) $dt->dayOfWeekIso;
            $qty = max((int) $ord->quantity, (int) ($ord->qty_isi_ulang + $ord->qty_galon_baru));
            $weekdays[$isoDay]['revenue'] += (int) $ord->total;
            $weekdays[$isoDay]['gallons'] += $qty;
            $weekdays[$isoDay]['orders']++;
        }

        $maxWeekdayRev = max(1, max(array_column($weekdays, 'revenue')));
        $busiestDay = null;
        $quietestDay = null;
        $hasWeekdaySales = false;

        foreach ($weekdays as $isoDay => &$wd) {
            $wd['compact'] = ChartFormatter::compactRupiah($wd['revenue']);
            $wd['pct'] = $wd['revenue'] > 0 ? min(100, max(5, (int) round(($wd['revenue'] / $maxWeekdayRev) * 100))) : 0;
            if ($wd['revenue'] > 0) {
                $hasWeekdaySales = true;
            }
            if ($busiestDay === null || $wd['revenue'] > $weekdays[$busiestDay]['revenue']) {
                $busiestDay = $isoDay;
            }
            if ($quietestDay === null || $wd['revenue'] < $weekdays[$quietestDay]['revenue']) {
                $quietestDay = $isoDay;
            }
        }
        unset($wd);

        if ($hasWeekdaySales && $busiestDay !== null) {
            $weekdays[$busiestDay]['is_busiest'] = true;
        }
        if ($hasWeekdaySales && $quietestDay !== null && $quietestDay !== $busiestDay) {
            $weekdays[$quietestDay]['is_quietest'] = true;
        }

        $weekdayScale = ChartFormatter::niceAxisScale($maxWeekdayRev, 4, 4500000);
        foreach ($weekdays as &$wd) {
            $wd['scale_pct'] = $wd['revenue'] > 0 ? min(100, max(2, (int) round(($wd['revenue'] / $weekdayScale['max']) * 100))) : 0;
        }
        unset($wd);

        $weekdayNarrative = ($hasWeekdaySales && $busiestDay && $quietestDay)
            ? "{$weekdays[$busiestDay]['full']} paling ramai, {$weekdays[$quietestDay]['full']} paling sepi."
            : 'Aktivitas penjualan per hari dalam seminggu.';

        return [
            'summaryTransactionsCount' => $totalTransactions,
            'summaryActiveCustomers' => $activeCustomersCount,
            'summaryAvgTransaction' => $avgTransactionValue,
            'summaryMarginPct' => $marginPct,
            'gapMonths' => $gapMonths,
            'gapMessage' => $gapMessage,
            'gapNoticeShort' => $gapNoticeShort,
            'growthNarrative' => $growthNarrative,
            'weekdayNarrative' => $weekdayNarrative,
            'weekdayScale' => $weekdayScale,
            'weekdayStats' => array_values($weekdays),
            'hasWeekdaySales' => $hasWeekdaySales,
            'busiestDayLabel' => $hasWeekdaySales && $busiestDay ? $weekdays[$busiestDay]['full'] : '-',
            'busiestDayCompact' => $hasWeekdaySales && $busiestDay ? $weekdays[$busiestDay]['compact'] : 'Rp 0',
            'quietestDayLabel' => $hasWeekdaySales && $quietestDay ? $weekdays[$quietestDay]['full'] : '-',
            'quietestDayCompact' => $hasWeekdaySales && $quietestDay ? $weekdays[$quietestDay]['compact'] : 'Rp 0',
        ];
    }

    /**
     * Membangun grafik tren omzet harian untuk periode laporan bulanan/rentang tanggal.
     *
     * @param  Collection<int, Order>  $validOrders
     * @return array<string, mixed>
     */
    public static function buildDailyTrend(string $dateFrom, string $dateTo, Collection $validOrders): array
    {
        $start = Carbon::parse($dateFrom)->startOfDay();
        $end = Carbon::parse($dateTo)->startOfDay();
        if ($end->lt($start)) {
            [$start, $end] = [$end, $start];
        }

        // Batasi agar tidak terlalu padat bila rentang sangat panjang (> 45 hari)
        if ($start->diffInDays($end) > 45) {
            $start = $end->copy()->subDays(30);
        }

        $dailyMap = [];
        $cursor = $start->copy();
        while ($cursor->lte($end)) {
            $key = $cursor->toDateString();
            $dailyMap[$key] = [
                'date' => $key,
                'short' => $cursor->format('d'),
                'full_date' => $cursor->translatedFormat('d M Y'),
                'revenue' => 0,
                'gallons' => 0,
                'orders' => 0,
                'pct' => 0,
                'compact' => 'Rp 0',
            ];
            $cursor->addDay();
        }

        foreach ($validOrders as $ord) {
            if (! $ord->created_at) {
                continue;
            }
            $key = $ord->created_at->toDateString();
            if (! isset($dailyMap[$key])) {
                continue;
            }
            $qty = max((int) $ord->quantity, (int) ($ord->qty_isi_ulang + $ord->qty_galon_baru));
            $dailyMap[$key]['revenue'] += (int) $ord->total;
            $dailyMap[$key]['gallons'] += $qty;
            $dailyMap[$key]['orders']++;
        }

        $maxRev = max(1, max(array_column($dailyMap, 'revenue')));
        $peakDay = null;
        $hasData = false;

        foreach ($dailyMap as $k => &$d) {
            $d['compact'] = ChartFormatter::compactRupiah($d['revenue']);
            $d['pct'] = $d['revenue'] > 0 ? min(100, max(6, (int) round(($d['revenue'] / $maxRev) * 100))) : 0;
            if ($d['revenue'] > 0) {
                $hasData = true;
                if ($peakDay === null || $d['revenue'] > $peakDay['revenue']) {
                    $peakDay = $d;
                }
            }
        }
        unset($d);

        return [
            'days' => array_values($dailyMap),
            'has_data' => $hasData,
            'peak_label' => $peakDay ? $peakDay['full_date'].' ('.$peakDay['compact'].')' : '-',
        ];
    }

    /**
     * Membangun analisis produk per kode barang (TY-101..TY-203) serta modal vs profit bulanan.
     *
     * @param  Collection<int, Order>  $yearOrders
     * @return array<string, mixed>
     */
    public static function buildProductProfitability(
        int $selectedYear,
        ?int $selectedMonth,
        Collection $yearOrders
    ): array {
        $items = self::loadInventoryItems();
        $shortMonths = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];
        $fullMonths = ChartFormatter::monthNames();

        $monthlyProfitability = [];
        foreach ($shortMonths as $mNum => $shortName) {
            $monthlyProfitability[$mNum] = [
                'month' => $mNum,
                'short_label' => $shortName,
                'full_label' => $fullMonths[$mNum],
                'revenue' => 0,
                'cost' => 0,
                'profit' => 0,
                'cost_pct' => 0,
                'profit_pct' => 0,
                'margin_pct' => 0.0,
                'compact_revenue' => 'Rp 0',
                'compact_cost' => 'Rp 0',
                'compact_profit' => 'Rp 0',
            ];
        }

        $productStats = [];
        foreach ($items as $item) {
            $productStats[$item->code] = [
                'code' => $item->code,
                'name' => $item->name,
                'unit' => $item->unit,
                'purchase_price' => (int) $item->purchase_price,
                'selling_price' => (int) $item->selling_price,
                'qty' => 0,
                'revenue' => 0,
                'cost' => 0,
                'profit' => 0,
                'margin_pct' => 0.0,
                'revenue_pct' => 0.0,
                'bar_pct' => 0,
                'compact_revenue' => 'Rp 0',
                'compact_cost' => 'Rp 0',
                'compact_profit' => 'Rp 0',
                'badge_label' => 'Belum terjual',
                'badge_tone' => 'neutral',
            ];
        }

        $scopeTotals = ['revenue' => 0, 'cost' => 0, 'profit' => 0, 'qty' => 0];
        $itemsByCode = $items->keyBy(fn (InventoryItem $it): string => strtoupper((string) $it->code));

        try {
            if (Schema::hasTable('order_items')) {
                $yearOrders->loadMissing('items');
            }
        } catch (\Throwable) {
        }

        foreach ($yearOrders as $ord) {
            $m = $ord->created_at ? (int) $ord->created_at->month : (int) now()->month;
            $lines = [];

            $tyOrderItems = $ord->relationLoaded('items')
                ? $ord->items->filter(fn ($oi): bool => str_starts_with(strtoupper((string) $oi->product_code), 'TY-'))
                : collect();

            if ($tyOrderItems->isNotEmpty()) {
                foreach ($tyOrderItems as $oi) {
                    $codeUpper = strtoupper((string) $oi->product_code);
                    $matched = $itemsByCode->get($codeUpper);
                    $qty = max(1, (int) $oi->quantity);
                    $price = (int) $oi->unit_price > 0 ? (int) $oi->unit_price : ($matched ? (int) $matched->selling_price : 0);
                    $unitCost = $matched ? (int) $matched->purchase_price : (str_starts_with($codeUpper, 'TY-1') ? 2000 : 0);
                    if ($matched && $price > 0 && $price < $unitCost) {
                        $unitCost = min($price, 2000);
                    }
                    $lines[] = [
                        'code' => $matched?->code ?? $codeUpper,
                        'name' => $matched?->name ?? (string) ($oi->product_name ?: $codeUpper),
                        'unit' => $matched?->unit ?? 'Galon',
                        'qty' => $qty,
                        'unit_sell' => $price,
                        'unit_cost' => $unitCost,
                    ];
                }
            } else {
                $qtyIsi = (int) $ord->qty_isi_ulang;
                $qtyBaru = (int) $ord->qty_galon_baru;

                if ($qtyIsi === 0 && $qtyBaru === 0) {
                    if ($ord->product_type === 'galon_baru') {
                        $qtyBaru = (int) $ord->quantity;
                    } else {
                        $qtyIsi = (int) $ord->quantity;
                    }
                }

                if ($qtyIsi > 0) {
                    $price = ($qtyBaru === 0 && (int) $ord->unit_price > 0)
                        ? (int) $ord->unit_price
                        : $ord->historicalPriceIsiUlang();
                    $matched = self::matchInventoryItem($items, 'isi_ulang', $price);
                    $lines[] = [
                        'code' => $matched?->code ?? 'ISI-LAIN',
                        'name' => $matched?->name ?? 'Air Isi Ulang Toya+',
                        'unit' => $matched?->unit ?? 'Galon',
                        'qty' => $qtyIsi,
                        'unit_sell' => $price,
                        'unit_cost' => $matched ? (int) $matched->purchase_price : 2000,
                    ];
                }

                if ($qtyBaru > 0) {
                    $price = ($qtyIsi === 0 && (int) $ord->unit_price > 0)
                        ? (int) $ord->unit_price
                        : $ord->historicalPriceGalonBaru();
                    $matched = self::matchInventoryItem($items, 'galon_baru', $price);
                    $defaultBaruCost = $matched ? (int) $matched->purchase_price : 0;
                    if ($matched && $price < $defaultBaruCost) {
                        // Harga custom lebih murah dari HPP galon+air standar (mis. paket uji coba / promo)
                        $defaultBaruCost = min($price, 2000);
                    }
                    $lines[] = [
                        'code' => $matched?->code ?? 'KEMASAN-LAIN',
                        'name' => $matched?->name ?? 'Beli Kemasan / Paket Galon',
                        'unit' => $matched?->unit ?? 'Galon',
                        'qty' => $qtyBaru,
                        'unit_sell' => $price,
                        'unit_cost' => $defaultBaruCost,
                    ];
                }
            }

            $inSelectedScope = $selectedMonth === null || $m === $selectedMonth;

            foreach ($lines as $line) {
                $rev = $line['qty'] * $line['unit_sell'];
                $cost = $line['qty'] * $line['unit_cost'];
                $profit = $rev - $cost;

                if (isset($monthlyProfitability[$m])) {
                    $monthlyProfitability[$m]['revenue'] += $rev;
                    $monthlyProfitability[$m]['cost'] += $cost;
                    $monthlyProfitability[$m]['profit'] += $profit;
                }

                if ($inSelectedScope) {
                    $scopeTotals['revenue'] += $rev;
                    $scopeTotals['cost'] += $cost;
                    $scopeTotals['profit'] += $profit;
                    $scopeTotals['qty'] += $line['qty'];

                    $codeKey = $line['code'];
                    if (! isset($productStats[$codeKey])) {
                        $productStats[$codeKey] = [
                            'code' => $codeKey,
                            'name' => $line['name'],
                            'unit' => $line['unit'],
                            'purchase_price' => $line['unit_cost'],
                            'selling_price' => $line['unit_sell'],
                            'qty' => 0,
                            'revenue' => 0,
                            'cost' => 0,
                            'profit' => 0,
                            'margin_pct' => 0.0,
                            'revenue_pct' => 0.0,
                            'bar_pct' => 0,
                            'compact_revenue' => 'Rp 0',
                            'compact_cost' => 'Rp 0',
                            'compact_profit' => 'Rp 0',
                            'badge_label' => 'Normal',
                            'badge_tone' => 'neutral',
                        ];
                    }

                    $productStats[$codeKey]['qty'] += $line['qty'];
                    $productStats[$codeKey]['revenue'] += $rev;
                    $productStats[$codeKey]['cost'] += $cost;
                    $productStats[$codeKey]['profit'] += $profit;
                }
            }
        }

        $maxMonthlyRev = max(array_column($monthlyProfitability, 'revenue'));
        $scale = ChartFormatter::niceAxisScale((int) $maxMonthlyRev, 3, 6000000);
        $monthlyOmzetProfitScale = ChartFormatter::niceAxisScale((int) max(1, $maxMonthlyRev), 3, 6000000);

        foreach ($monthlyProfitability as &$mp) {
            $mp['margin_pct'] = $mp['revenue'] > 0 ? round(($mp['profit'] / $mp['revenue']) * 100, 1) : 0.0;
            $mp['compact_revenue'] = ChartFormatter::compactRupiah($mp['revenue']);
            $mp['compact_cost'] = ChartFormatter::compactRupiah($mp['cost']);
            $mp['compact_profit'] = ChartFormatter::compactRupiah($mp['profit']);
            $mp['cost_pct'] = $mp['cost'] > 0 ? min(100, round(($mp['cost'] / $scale['max']) * 100, 1)) : 0;
            $mp['profit_pct'] = $mp['profit'] > 0 ? min(100, round(($mp['profit'] / $scale['max']) * 100, 1)) : 0;
            $mp['omzet_bar_pct'] = $mp['revenue'] > 0 ? min(100, max(2, round(($mp['revenue'] / $monthlyOmzetProfitScale['max']) * 100, 1))) : 0;
            $mp['profit_bar_pct'] = $mp['profit'] > 0 ? min(100, max(2, round(($mp['profit'] / $monthlyOmzetProfitScale['max']) * 100, 1))) : 0;
            if ($mp['cost_pct'] + $mp['profit_pct'] > 100) {
                $mp['profit_pct'] = max(0, round(100 - $mp['cost_pct'], 1));
            }
        }
        unset($mp);

        $totalScopeRev = max(1, $scopeTotals['revenue']);
        $maxProdRev = max(1, max(array_column($productStats, 'revenue')));
        $productDualScale = ChartFormatter::niceAxisScale($maxProdRev, 3, 15000000);

        foreach ($productStats as &$ps) {
            $codeUpper = strtoupper((string) ($ps['code'] ?? ''));
            $shortName = match ($codeUpper) {
                'TY-101' => 'Air 7k',
                'TY-102' => 'Air 6k',
                'TY-103' => 'Air 5k',
                'TY-104' => 'Air 8k',
                'TY-105' => 'Air 10k',
                'TY-201' => 'Galon kran',
                'TY-202', 'TY-203' => 'Paket galon + air',
                default => (str_contains(strtolower($ps['name']), 'paket') ? 'Paket galon + air' : $ps['name']),
            };
            $ps['short_name'] = $shortName;
            $ps['omzet_bar_pct'] = $ps['revenue'] > 0 ? min(100, max(2, round(($ps['revenue'] / $productDualScale['max']) * 100, 1))) : 0;
            $ps['profit_bar_pct'] = $ps['profit'] > 0 ? min(100, max(2, round(($ps['profit'] / $productDualScale['max']) * 100, 1))) : 0;
            $ps['margin_pct'] = $ps['revenue'] > 0
                ? round(($ps['profit'] / $ps['revenue']) * 100, 1)
                : ($ps['selling_price'] > 0 ? round((($ps['selling_price'] - $ps['purchase_price']) / $ps['selling_price']) * 100, 1) : 0.0);
            $ps['revenue_pct'] = $scopeTotals['revenue'] > 0 ? round(($ps['revenue'] / $totalScopeRev) * 100, 1) : 0.0;
            $ps['bar_pct'] = $ps['revenue'] > 0 ? min(100, max(3, (int) round(($ps['revenue'] / $maxProdRev) * 100))) : 0;
            $ps['compact_revenue'] = ChartFormatter::compactRupiah($ps['revenue']);
            $ps['compact_cost'] = ChartFormatter::compactRupiah($ps['cost']);
            $ps['compact_profit'] = ChartFormatter::compactRupiah($ps['profit']);

            if ($ps['qty'] === 0) {
                $ps['badge_label'] = 'Belum terjual';
                $ps['badge_tone'] = 'muted';
            } elseif ($ps['revenue_pct'] >= 35) {
                $ps['badge_label'] = 'Andalan';
                $ps['badge_tone'] = 'blue';
            } elseif ($ps['margin_pct'] < 20) {
                $ps['badge_label'] = 'Margin tipis';
                $ps['badge_tone'] = 'amber';
            } else {
                $ps['badge_label'] = 'Margin tinggi';
                $ps['badge_tone'] = 'green';
            }
        }
        unset($ps);

        usort($productStats, fn (array $a, array $b): int => $b['revenue'] <=> $a['revenue']);

        $topProd = ! empty($productStats) ? $productStats[0] : null;
        $topProdLabel = $topProd ? ($topProd['short_name'] === 'Air 7k' ? 'Air isi ulang 7k' : $topProd['name']) : 'Air isi ulang';
        $topProductNarrative = "{$topProdLabel} menjadi penyumbang terbesar.";

        return [
            'productKpis' => [
                'revenue' => $scopeTotals['revenue'],
                'cost' => $scopeTotals['cost'],
                'profit' => $scopeTotals['profit'],
                'qty' => $scopeTotals['qty'],
                'margin_pct' => $scopeTotals['revenue'] > 0 ? round(($scopeTotals['profit'] / $scopeTotals['revenue']) * 100, 1) : 0.0,
                'compact_revenue' => ChartFormatter::compactRupiah($scopeTotals['revenue']),
                'compact_cost' => ChartFormatter::compactRupiah($scopeTotals['cost']),
                'compact_profit' => ChartFormatter::compactRupiah($scopeTotals['profit']),
            ],
            'monthlyModalProfit' => array_values($monthlyProfitability),
            'modalProfitScale' => $scale,
            'monthlyOmzetProfitScale' => $monthlyOmzetProfitScale,
            'productRows' => $productStats,
            'productDualScale' => $productDualScale,
            'topProductNarrative' => $topProductNarrative,
        ];
    }

    /**
     * Membangun analitik pelanggan: Top 10, insight 80/20, segmentasi, baru vs lama, dan follow-up.
     *
     * @param  Collection<int, Order>  $yearOrders
     * @return array<string, mixed>
     */
    public static function buildCustomerAnalytics(
        int $selectedYear,
        ?int $selectedMonth,
        Collection $yearOrders
    ): array {
        $fullMonths = ChartFormatter::monthNames();
        $shortMonths = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        try {
            if (Schema::hasTable('customers')) {
                $yearOrders->loadMissing('customer');
            }
        } catch (\Throwable) {
        }

        $allFirstOrders = [];
        try {
            $firstByCustomerRows = Order::query()
                ->where('status', '!=', 'dibatalkan')
                ->whereNotNull('customer_id')
                ->selectRaw('customer_id, MIN(created_at) as first_at')
                ->groupBy('customer_id')
                ->get();

            foreach ($firstByCustomerRows as $row) {
                if (! empty($row->first_at)) {
                    $allFirstOrders['cust:'.(int) $row->customer_id] = Carbon::parse($row->first_at);
                }
            }

            $firstRows = Order::query()
                ->where('status', '!=', 'dibatalkan')
                ->whereNull('customer_id')
                ->whereNotIn('customer_phone', ['6280000000000', '080000000000', ''])
                ->selectRaw('customer_phone, MIN(created_at) as first_at')
                ->groupBy('customer_phone')
                ->get();

            foreach ($firstRows as $row) {
                if (! empty($row->first_at)) {
                    $allFirstOrders[(string) $row->customer_phone] = Carbon::parse($row->first_at);
                }
            }
        } catch (\Throwable) {
        }

        // Pelanggan baru vs pelanggan lama per bulan di tahun terpilih
        $monthlyNewVsRepeat = [];
        foreach ($shortMonths as $mNum => $shortName) {
            $monthlyNewVsRepeat[$mNum] = [
                'month' => $mNum,
                'short_label' => $shortName,
                'full_label' => $fullMonths[$mNum],
                'new_customers' => 0,
                'repeat_customers' => 0,
                'new_pct' => 0,
                'repeat_pct' => 0,
                'new_keys' => [],
                'repeat_keys' => [],
            ];
        }

        $scopeCustomers = [];
        $scopeOrders = $selectedMonth !== null
            ? $yearOrders->filter(fn (Order $ord): bool => $ord->created_at && (int) $ord->created_at->month === $selectedMonth)
            : $yearOrders;

        foreach ($yearOrders as $ord) {
            $key = self::customerKey($ord);
            if ($key === '') {
                continue;
            }
            $m = $ord->created_at ? (int) $ord->created_at->month : (int) now()->month;
            $firstDt = $allFirstOrders[$key] ?? ($allFirstOrders[$ord->customer_phone] ?? null);
            $isFirstMonth = $firstDt && (int) $firstDt->year === $selectedYear && (int) $firstDt->month === $m;

            if (isset($monthlyNewVsRepeat[$m])) {
                if ($isFirstMonth) {
                    $monthlyNewVsRepeat[$m]['new_keys'][$key] = true;
                } else {
                    $monthlyNewVsRepeat[$m]['repeat_keys'][$key] = true;
                }
            }
        }

        $maxCustCount = 1;
        foreach ($monthlyNewVsRepeat as &$mr) {
            // Jika pelanggan baru beli >1x di bulan yang sama, hitung di new_customers saja
            foreach (array_keys($mr['new_keys']) as $nk) {
                unset($mr['repeat_keys'][$nk]);
            }
            $mr['new_customers'] = count($mr['new_keys']);
            $mr['repeat_customers'] = count($mr['repeat_keys']);
            unset($mr['new_keys'], $mr['repeat_keys']);
            $maxCustCount = max($maxCustCount, $mr['new_customers'], $mr['repeat_customers']);
        }
        unset($mr);

        foreach ($monthlyNewVsRepeat as &$mr) {
            $mr['new_pct'] = $mr['new_customers'] > 0 ? min(100, max(6, (int) round(($mr['new_customers'] / $maxCustCount) * 100))) : 0;
            $mr['repeat_pct'] = $mr['repeat_customers'] > 0 ? min(100, max(6, (int) round(($mr['repeat_customers'] / $maxCustCount) * 100))) : 0;
        }
        unset($mr);

        foreach ($scopeOrders as $ord) {
            $key = self::customerKey($ord);
            if ($key === '') {
                continue;
            }
            $qty = max((int) $ord->quantity, (int) ($ord->qty_isi_ulang + $ord->qty_galon_baru));
            if (! isset($scopeCustomers[$key])) {
                $scopeCustomers[$key] = [
                    'key' => $key,
                    'customer_id' => $ord->customer_id ? (int) $ord->customer_id : null,
                    'customer_code' => (string) ($ord->customer?->customer_code ?? ''),
                    'name' => (string) ($ord->customer?->name ?: $ord->customer_name),
                    'phone' => (string) $ord->customer_phone,
                    'orders' => 0,
                    'gallons' => 0,
                    'revenue' => 0,
                ];
            }
            $scopeCustomers[$key]['orders']++;
            $scopeCustomers[$key]['gallons'] += $qty;
            $scopeCustomers[$key]['revenue'] += (int) $ord->total;
        }

        $totalScopeRevenue = array_sum(array_column($scopeCustomers, 'revenue'));
        $totalActiveCustomers = count($scopeCustomers);

        usort($scopeCustomers, fn (array $a, array $b): int => $b['revenue'] <=> $a['revenue']);

        // Segmentasi berdasarkan jumlah order pada cakupan aktif
        $segments = [
            'once' => ['label' => 'Sekali beli', 'desc' => '1 kali order', 'count' => 0, 'tone' => 'slate'],
            'occasional' => ['label' => 'Kadang-kadang', 'desc' => '2 – 4 kali order', 'count' => 0, 'tone' => 'amber'],
            'loyal' => ['label' => 'Langganan', 'desc' => '5 – 19 kali order', 'count' => 0, 'tone' => 'blue'],
            'super_loyal' => ['label' => 'Super loyal', 'desc' => '≥ 20 kali order', 'count' => 0, 'tone' => 'green'],
        ];

        $top3Rev = 0;
        $paretoCum = 0;
        $paretoCount = 0;
        foreach ($scopeCustomers as $idx => $sc) {
            if ($sc['orders'] === 1) {
                $segments['once']['count']++;
            } elseif ($sc['orders'] <= 4) {
                $segments['occasional']['count']++;
            } elseif ($sc['orders'] <= 19) {
                $segments['loyal']['count']++;
            } else {
                $segments['super_loyal']['count']++;
            }

            if ($idx < 3) {
                $top3Rev += $sc['revenue'];
            }
            if ($totalScopeRevenue > 0 && $paretoCum < ($totalScopeRevenue * 0.8)) {
                $paretoCum += $sc['revenue'];
                $paretoCount++;
            }
        }

        $top3SharePct = $totalScopeRevenue > 0 ? round(($top3Rev / $totalScopeRevenue) * 100, 1) : 0.0;
        $paretoCustomerSharePct = $totalActiveCustomers > 0 ? round(($paretoCount / $totalActiveCustomers) * 100, 1) : 0.0;

        $customerLookup = collect();
        $customerLookupById = collect();
        try {
            if (Schema::hasTable('customers')) {
                $topTen = array_slice($scopeCustomers, 0, 10);
                $custIds = array_values(array_filter(array_column($topTen, 'customer_id')));
                if (! empty($custIds)) {
                    $customerLookupById = Customer::whereIn('id', $custIds)->get()->keyBy('id');
                }
                $phones = array_values(array_filter(array_column($topTen, 'phone')));
                if (! empty($phones)) {
                    $customerLookup = Customer::whereIn('phone', $phones)->get()->keyBy('phone');
                }
            }
        } catch (\Throwable) {
        }

        $topCustomers = array_slice($scopeCustomers, 0, 10);
        $maxTopRev = max(1, ! empty($topCustomers) ? $topCustomers[0]['revenue'] : 1);
        $topCustomerScale = ChartFormatter::niceAxisScale($maxTopRev, 3, 3000000);

        foreach ($topCustomers as &$tc) {
            $custModel = ! empty($tc['customer_id'])
                ? ($customerLookupById->get($tc['customer_id']) ?? $customerLookup->get($tc['phone']))
                : $customerLookup->get($tc['phone']);
            $tc['name'] = (string) ($custModel?->name ?: $tc['name']);
            $tc['customer_code'] = (string) ($custModel?->customer_code ?: ($tc['customer_code'] ?? ''));
            $tc['customer_id'] = $custModel?->id ?? $tc['customer_id'];
            $tc['share_pct'] = $totalScopeRevenue > 0 ? round(($tc['revenue'] / $totalScopeRevenue) * 100, 1) : 0.0;
            $tc['bar_pct'] = $tc['revenue'] > 0 ? min(100, max(6, (int) round(($tc['revenue'] / $maxTopRev) * 100))) : 0;
            $tc['scale_bar_pct'] = $tc['revenue'] > 0 ? min(100, max(2, round(($tc['revenue'] / $topCustomerScale['max']) * 100, 1))) : 0;
            $tc['compact'] = ChartFormatter::compactRupiah($tc['revenue']);
        }
        unset($tc);

        // Daftar pelanggan langganan (>= 3 order sepanjang waktu) yang sudah > 30 hari tidak order
        $followUpCustomers = [];
        try {
            $cutoffDt = Carbon::now()->subDays(30);
            $loyalByCust = Order::query()
                ->where('status', '!=', 'dibatalkan')
                ->whereNotNull('customer_id')
                ->selectRaw('customer_id, MAX(customer_phone) as customer_phone, MAX(customer_name) as customer_name, COUNT(*) as order_count, SUM(total) as total_spent, MAX(created_at) as last_order_at')
                ->groupBy('customer_id')
                ->havingRaw('COUNT(*) >= 3')
                ->get();

            $loyalUnlinked = Order::query()
                ->where('status', '!=', 'dibatalkan')
                ->whereNull('customer_id')
                ->whereNotIn('customer_phone', ['6280000000000', '080000000000', ''])
                ->selectRaw('NULL as customer_id, customer_phone, MAX(customer_name) as customer_name, COUNT(*) as order_count, SUM(total) as total_spent, MAX(created_at) as last_order_at')
                ->groupBy('customer_phone')
                ->havingRaw('COUNT(*) >= 3')
                ->get();

            $loyalStats = $loyalByCust
                ->concat($loyalUnlinked)
                ->sortByDesc('order_count')
                ->values();

            $followIds = $loyalStats->pluck('customer_id')->filter()->all();
            $followPhones = $loyalStats->pluck('customer_phone')->filter()->all();
            $followLookupById = Schema::hasTable('customers') && ! empty($followIds)
                ? Customer::whereIn('id', $followIds)->get()->keyBy('id')
                : collect();
            $followLookup = Schema::hasTable('customers') && ! empty($followPhones)
                ? Customer::whereIn('phone', $followPhones)->get()->keyBy('phone')
                : collect();

            foreach ($loyalStats as $st) {
                if (empty($st->last_order_at)) {
                    continue;
                }
                $lastDt = Carbon::parse($st->last_order_at);
                if ($lastDt->gt($cutoffDt)) {
                    continue;
                }

                $daysAgo = max(1, (int) $lastDt->diffInDays(Carbon::now()));
                $custModel = ! empty($st->customer_id)
                    ? ($followLookupById->get((int) $st->customer_id) ?? $followLookup->get($st->customer_phone))
                    : $followLookup->get($st->customer_phone);
                $displayName = $custModel?->name ?? (string) $st->customer_name;
                $rawPhone = (string) ($custModel?->phone ?: $st->customer_phone);
                $hasReal = Customer::isRealPhone($rawPhone);
                $waPhone = $hasReal ? Order::normalizePhone($rawPhone) : '';
                $waText = rawurlencode("Halo {$displayName}, dari Depot TOYA+. Sudah {$daysAgo} hari sejak pesanan terakhir Anda. Apakah perlu isi ulang galon hari ini?");

                $followUpCustomers[] = [
                    'id' => $custModel?->id,
                    'customer_code' => $custModel?->customer_code ?? '',
                    'name' => $displayName,
                    'phone' => $rawPhone,
                    'total_orders' => (int) $st->order_count,
                    'compact_spent' => ChartFormatter::compactRupiah((int) $st->total_spent),
                    'last_order_label' => $lastDt->translatedFormat('d M Y'),
                    'days_ago' => $daysAgo,
                    'whatsapp_url' => $waPhone !== '' ? "https://wa.me/{$waPhone}?text={$waText}" : null,
                ];

                if (count($followUpCustomers) >= 15) {
                    break;
                }
            }
        } catch (\Throwable) {
        }

        return [
            'totalActiveCustomersInScope' => $totalActiveCustomers,
            'topCustomers' => $topCustomers,
            'topCustomerScale' => $topCustomerScale,
            'top3SharePct' => $top3SharePct,
            'paretoCount' => $paretoCount,
            'paretoCustomerSharePct' => $paretoCustomerSharePct,
            'customerSegments' => array_values($segments),
            'monthlyNewVsRepeat' => array_values($monthlyNewVsRepeat),
            'followUpCustomers' => $followUpCustomers,
        ];
    }

    /**
     * Memuat katalog barang internal beserta fallback jika tabel belum tersedia.
     *
     * @return Collection<int, InventoryItem>
     */
    protected static function loadInventoryItems(): Collection
    {
        try {
            if (Schema::hasTable('inventory_items')) {
                $rows = InventoryItem::query()->orderBy('sort_order')->orderBy('id')->get();
                if ($rows->isNotEmpty()) {
                    return $rows;
                }
            }
        } catch (\Throwable) {
        }

        return collect(InventoryItem::defaultItems())->map(fn (array $row): InventoryItem => new InventoryItem($row));
    }

    /**
     * Mencocokkan jenis produk & harga transaksi dengan item di tabel Data barang.
     *
     * @param  Collection<int, InventoryItem>  $items
     */
    protected static function matchInventoryItem(Collection $items, string $type, int $unitPrice): ?InventoryItem
    {
        $isRefill = fn (InventoryItem $it): bool => str_starts_with(strtoupper((string) $it->code), 'TY-1')
            || (stripos((string) $it->name, 'Isi Ulang') !== false && stripos((string) $it->name, 'Galon +') === false);

        $pool = $items->filter(fn (InventoryItem $it): bool => $type === 'isi_ulang' ? $isRefill($it) : ! $isRefill($it));
        if ($pool->isEmpty()) {
            $pool = $items;
        }

        $exact = $pool->first(fn (InventoryItem $it): bool => (int) $it->selling_price === $unitPrice);
        if ($exact) {
            return $exact;
        }

        if ($type === 'isi_ulang') {
            return $pool->sortBy(fn (InventoryItem $it): int => abs((int) $it->selling_price - $unitPrice))->first();
        }

        return null;
    }

    protected static function customerKey(Order $order): string
    {
        if (! empty($order->customer_id)) {
            return 'cust:'.(int) $order->customer_id;
        }

        $phone = trim((string) $order->customer_phone);
        if (Customer::isRealPhone($phone)) {
            return $phone;
        }

        $name = trim(strtolower((string) $order->customer_name));

        return $name !== '' ? 'name:'.$name : '';
    }
}
