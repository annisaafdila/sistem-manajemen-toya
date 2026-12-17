<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Income;
use App\Models\InventoryItem;
use App\Models\Order;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ToyaExcelReportBuilder
{
    private const MONTH_LABELS = [
        1 => '01 - Januari',
        2 => '02 - Februari',
        3 => '03 - Maret',
        4 => '04 - April',
        5 => '05 - Mei',
        6 => '06 - Juni',
        7 => '07 - Juli',
        8 => '08 - Agustus',
        9 => '09 - September',
        10 => '10 - Oktober',
        11 => '11 - November',
        12 => '12 - Desember',
    ];

    /**
     * Mengekspor data transaksi & laporan pivot ke dalam workbook Excel (.xlsx) multi-sheet.
     */
    public static function downloadTransactionWorkbook(
        string $exportType,
        string $dateFrom,
        string $dateTo,
        string $orderSource = ''
    ): StreamedResponse {
        $isAll = empty($dateFrom) || empty($dateTo) || $dateFrom === 'all' || $dateTo === 'all';
        $orders = collect();
        if ($exportType !== 'expenses') {
            $orderQuery = Order::query();
            if (! $isAll) {
                $orderQuery->whereDate('created_at', '>=', $dateFrom)
                    ->whereDate('created_at', '<=', $dateTo);
            }

            if ($exportType === 'cashflow') {
                $orderQuery->where('status', '!=', 'dibatalkan');
            }

            if ($orderSource !== '' && Schema::hasColumn('orders', 'order_source')) {
                if ($orderSource === 'website') {
                    $orderQuery->where(function ($q): void {
                        $q->where('order_source', 'website')
                            ->orWhere(function ($q2): void {
                                $q2->whereNull('order_source')->where('is_manual', false);
                            });
                    });
                } else {
                    $orderQuery->where('order_source', $orderSource);
                }
            }

            $orders = $orderQuery->orderByDesc('created_at')->orderByDesc('id')->get();
        }

        $expenses = collect();
        if ($exportType !== 'sales' && Schema::hasTable('expenses')) {
            $expenseQuery = Expense::query();
            if (! $isAll) {
                $expenseQuery->whereDate('expense_date', '>=', $dateFrom)
                    ->whereDate('expense_date', '<=', $dateTo);
            }
            $expenses = $expenseQuery->orderByDesc('expense_date')
                ->orderByDesc('id')
                ->get();
        }

        $normalized = self::buildTransactionRows($orders, $expenses);
        $lastDataRow = max(2, count($normalized) + 1);

        $periodLabelFrom = $isAll ? 'Semua Data' : $dateFrom;
        $periodLabelTo = $isAll ? 'Keseluruhan' : $dateTo;

        $sheets = [
            self::buildRawDataSheet($normalized, $lastDataRow),
            self::buildMonthlyPivotSheet($normalized, $lastDataRow, $periodLabelFrom, $periodLabelTo),
            self::buildAnalyticsPivotSheet($normalized, $lastDataRow, $periodLabelFrom, $periodLabelTo),
        ];

        $prefix = match ($exportType) {
            'cashflow' => 'laporan-arus-kas-pivot-toya',
            'expenses' => 'laporan-pengeluaran-pivot-toya',
            default => 'laporan-penjualan-pivot-toya',
        };
        $dateSuffix = $isAll ? 'semua-data' : "{$dateFrom}-sd-{$dateTo}";
        $filename = "{$prefix}-{$dateSuffix}.xlsx";

        ActivityLog::record(
            'laporan',
            'Ekspor Excel & Pivot',
            "Mengunduh workbook Excel (.xlsx) & laporan pivot ({$exportType}) periode {$periodLabelFrom} s/d {$periodLabelTo}"
        );

        return XlsxWorkbookExporter::streamDownload($filename, $sheets);
    }

    /**
     * Mengekspor workbook backup Excel (.xlsx) dengan format resmi TOYA+:
     * Sheet 1: Pesanan Penjualan (13 kolom: No, Tanggal, Customer ID, Nama Customer, Kode Barang, Nama Barang, Qty, Satuan, Harga Beli, Harga Jual, Total Harga Beli, Total Harga Jual, Total Profit)
     * Sheet 2: Pemasukan & Pengeluaran (Arus Kas bulanan/periode).
     */
    public static function downloadBackupWorkbook(
        bool $includeSales,
        bool $includeCashflow,
        string $dateFrom,
        string $dateTo
    ): StreamedResponse {
        if (! $includeSales && ! $includeCashflow) {
            $includeSales = true;
        }

        $isAll = empty($dateFrom) || empty($dateTo) || $dateFrom === 'all' || $dateTo === 'all';
        $sheets = [];

        if ($includeSales) {
            $sheets[] = self::buildToyaSalesBackupSheet($isAll, $dateFrom, $dateTo);
        }

        if ($includeCashflow) {
            $sheets[] = self::buildToyaCashflowBackupSheet($isAll, $dateFrom, $dateTo);
        }

        $partLabel = ($includeSales && $includeCashflow)
            ? 'pesanan-dan-arus-kas'
            : ($includeSales ? 'pesanan' : 'pemasukan-pengeluaran');
        $dateSuffix = $isAll ? 'semua-data' : "{$dateFrom}-sd-{$dateTo}";
        $filename = "backup-toya-{$partLabel}-{$dateSuffix}.xlsx";

        $periodLog = $isAll ? 'Semua Data' : "{$dateFrom} s/d {$dateTo}";
        ActivityLog::record(
            'laporan',
            'Ekspor Backup Excel TOYA+',
            "Mengunduh backup Excel ({$partLabel}) periode {$periodLog}"
        );

        return XlsxWorkbookExporter::streamDownload($filename, $sheets);
    }

    /**
     * Sheet Pesanan Penjualan dengan format 13 kolom standar pembukuan TOYA+.
     *
     * @return array<string, mixed>
     */
    private static function buildToyaSalesBackupSheet(bool $isAll, string $dateFrom, string $dateTo): array
    {
        $orderQuery = Order::with(['customer', 'items'])
            ->whereNotIn('status', ['dibatalkan', 'menunggu_konfirmasi']);

        if (! $isAll) {
            $orderQuery->whereDate('created_at', '>=', $dateFrom)
                ->whereDate('created_at', '<=', $dateTo);
        }

        $orders = $orderQuery->orderBy('created_at')->orderBy('id')->get();

        $invByCode = collect();
        $invBySellingPrice = collect();
        if (Schema::hasTable('inventory_items')) {
            $invItems = InventoryItem::all();
            $invByCode = $invItems->keyBy(fn ($it): string => strtoupper(trim((string) $it->code)));
            $invBySellingPrice = $invItems->keyBy(fn ($it): int => (int) $it->selling_price);
        }

        $headers = [
            'No',
            'Tanggal',
            'Customer ID',
            'Nama Customer',
            'Kode Barang',
            'Nama Barang',
            'Qty',
            'Satuan',
            'Harga Beli',
            'Harga Jual',
            'Total Harga Beli',
            'Total Harga Jual',
            'Total Profit',
        ];

        $sheetRows = [
            array_map(fn (string $h): array => ['v' => $h, 's' => 1], $headers),
        ];

        $no = 0;
        foreach ($orders as $ord) {
            $no++;
            $dtStr = $ord->created_at ? $ord->created_at->format('d/m/Y') : '-';
            $customerCode = (string) ($ord->customer?->customer_code ?: '-');
            $customerName = (string) ($ord->customer?->name ?: $ord->customer_name ?: '-');
            $qty = max(1, (int) $ord->quantity);
            $totalSell = (int) $ord->total;
            $unitSell = (int) ($ord->unit_price > 0 ? $ord->unit_price : ($qty > 0 ? round($totalSell / $qty) : 0));

            $firstItem = $ord->items->first();
            $itemCode = '';
            $itemName = '';
            $unitBuy = 2000;

            if ($firstItem && str_starts_with(strtoupper((string) $firstItem->product_code), 'TY-')) {
                $itemCode = strtoupper(trim((string) $firstItem->product_code));
                $matchedInv = $invByCode->get($itemCode);
                $itemName = (string) ($matchedInv?->name ?: $firstItem->product_name);
                $unitBuy = $matchedInv ? (int) $matchedInv->purchase_price : (str_starts_with($itemCode, 'TY-2') ? 38000 : 2000);
            } else {
                $matchedInv = $invBySellingPrice->get($unitSell);
                if ($matchedInv) {
                    $itemCode = strtoupper((string) $matchedInv->code);
                    $itemName = (string) $matchedInv->name;
                    $unitBuy = (int) $matchedInv->purchase_price;
                } elseif ($ord->product_type === 'galon_baru') {
                    $itemCode = 'TY-203';
                    $itemName = 'Galon + Air Isi Ulang Toya+';
                    $unitBuy = 38000;
                } else {
                    $kPrice = $unitSell >= 1000 ? ((int) round($unitSell / 1000)).'k' : (string) $unitSell;
                    $itemCode = match ($unitSell) {
                        7000 => 'TY-101',
                        6000 => 'TY-102',
                        5000 => 'TY-103',
                        8000 => 'TY-104',
                        default => 'TY-101',
                    };
                    $itemName = "Air Isi Ulang Toya+ {$kPrice}";
                    $unitBuy = $unitSell === 0 ? 0 : 2000;
                }
            }

            $totalBuy = $qty * $unitBuy;
            $profit = $totalSell - $totalBuy;

            $sheetRows[] = [
                ['v' => $no, 'type' => 'n', 's' => 14],
                ['v' => $dtStr, 's' => 14],
                ['v' => $customerCode, 's' => 2],
                ['v' => $customerName, 's' => 2],
                ['v' => $itemCode, 's' => 14],
                ['v' => $itemName, 's' => 2],
                ['v' => $qty, 'type' => 'n', 's' => 14],
                ['v' => 'Galon', 's' => 14],
                ['v' => $unitBuy, 'type' => 'n', 's' => 12],
                ['v' => $unitSell, 'type' => 'n', 's' => 12],
                ['v' => $totalBuy, 'type' => 'n', 's' => 12],
                ['v' => $totalSell, 'type' => 'n', 's' => 12],
                ['v' => $profit, 'type' => 'n', 's' => 12],
            ];
        }

        $lastDataRow = max(2, count($sheetRows));
        if ($no > 0) {
            $sheetRows[] = [
                ['v' => '', 's' => 4],
                ['v' => 'TOTAL', 's' => 4],
                ['v' => '', 's' => 4],
                ['v' => $no.' transaksi', 's' => 4],
                ['v' => '', 's' => 4],
                ['v' => '', 's' => 4],
                ['f' => "SUM(G2:G{$lastDataRow})", 's' => 5],
                ['v' => 'Galon', 's' => 4],
                ['v' => '', 's' => 4],
                ['v' => '', 's' => 4],
                ['f' => "SUM(K2:K{$lastDataRow})", 's' => 13],
                ['f' => "SUM(L2:L{$lastDataRow})", 's' => 13],
                ['f' => "SUM(M2:M{$lastDataRow})", 's' => 13],
            ];
        }

        return [
            'name' => 'Pesanan Penjualan',
            'freeze_row' => 1,
            'auto_filter' => "A1:M{$lastDataRow}",
            'col_widths' => [6, 13, 14, 24, 14, 28, 8, 10, 14, 14, 17, 17, 16],
            'rows' => $sheetRows,
        ];
    }

    /**
     * Sheet Pemasukan & Pengeluaran (Arus Kas) periode terpilih.
     *
     * @return array<string, mixed>
     */
    private static function buildToyaCashflowBackupSheet(bool $isAll, string $dateFrom, string $dateTo): array
    {
        $entries = [];

        // 1. Pemasukan dari penjualan (lunas / dibayar)
        $orderQuery = Order::with('customer')
            ->whereNotIn('status', ['dibatalkan', 'menunggu_konfirmasi']);
        if (! $isAll) {
            $orderQuery->whereDate('created_at', '>=', $dateFrom)
                ->whereDate('created_at', '<=', $dateTo);
        }
        foreach ($orderQuery->orderBy('created_at')->orderBy('id')->get() as $ord) {
            $paid = max(0, (int) $ord->total - (int) $ord->remainingReceivable());
            if ($paid <= 0) {
                continue;
            }
            $dt = $ord->created_at ?: now();
            $custName = (string) ($ord->customer?->name ?: $ord->customer_name ?: '-');
            $entries[] = [
                'sort' => $dt->format('Y-m-d H:i:s'),
                'date' => $dt->format('d/m/Y'),
                'kind' => 'Pemasukan',
                'category' => 'Penjualan Galon',
                'desc' => "{$custName} ({$ord->quantity} galon)",
                'method' => $ord->paymentMethodLabel(),
                'in' => $paid,
                'out' => 0,
            ];
        }

        // 2. Pemasukan lain (incomes)
        if (Schema::hasTable('incomes')) {
            $incQuery = Income::query();
            if (! $isAll) {
                $incQuery->whereDate('income_date', '>=', $dateFrom)
                    ->whereDate('income_date', '<=', $dateTo);
            }
            foreach ($incQuery->orderBy('income_date')->orderBy('id')->get() as $inc) {
                $dt = $inc->income_date ?: now();
                $entries[] = [
                    'sort' => $dt->format('Y-m-d 12:00:00'),
                    'date' => $dt->format('d/m/Y'),
                    'kind' => 'Pemasukan',
                    'category' => (string) ($inc->category ?: 'Pemasukan Lain'),
                    'desc' => (string) ($inc->description ?: '-'),
                    'method' => ucfirst((string) ($inc->payment_method ?: 'Tunai')),
                    'in' => (int) $inc->amount,
                    'out' => 0,
                ];
            }
        }

        // 3. Pengeluaran operasional (expenses)
        if (Schema::hasTable('expenses')) {
            $expQuery = Expense::query();
            if (! $isAll) {
                $expQuery->whereDate('expense_date', '>=', $dateFrom)
                    ->whereDate('expense_date', '<=', $dateTo);
            }
            foreach ($expQuery->orderBy('expense_date')->orderBy('id')->get() as $exp) {
                $dt = $exp->expense_date ?: now();
                $entries[] = [
                    'sort' => $dt->format('Y-m-d 23:59:59'),
                    'date' => $dt->format('d/m/Y'),
                    'kind' => 'Pengeluaran',
                    'category' => $exp->categoryLabel(),
                    'desc' => (string) ($exp->description ?: $exp->categoryLabel()),
                    'method' => ucfirst((string) ($exp->payment_method ?: 'Tunai')),
                    'in' => 0,
                    'out' => (int) $exp->amount,
                ];
            }
        }

        usort($entries, fn (array $a, array $b): int => strcmp($a['sort'], $b['sort']));

        $headers = [
            'No',
            'Tanggal',
            'Jenis',
            'Kategori',
            'Keterangan',
            'Metode Bayar',
            'Pemasukan',
            'Pengeluaran',
        ];

        $sheetRows = [
            array_map(fn (string $h): array => ['v' => $h, 's' => 1], $headers),
        ];

        $no = 0;
        foreach ($entries as $e) {
            $no++;
            $sheetRows[] = [
                ['v' => $no, 'type' => 'n', 's' => 14],
                ['v' => $e['date'], 's' => 14],
                ['v' => $e['kind'], 's' => 14],
                ['v' => $e['category'], 's' => 2],
                ['v' => $e['desc'], 's' => 2],
                ['v' => $e['method'], 's' => 14],
                ['v' => $e['in'], 'type' => 'n', 's' => 12],
                ['v' => $e['out'], 'type' => 'n', 's' => 12],
            ];
        }

        $lastDataRow = max(2, count($sheetRows));
        if ($no > 0) {
            $totalRowNum = $lastDataRow + 1;
            $sheetRows[] = [
                ['v' => '', 's' => 4],
                ['v' => 'TOTAL', 's' => 4],
                ['v' => '', 's' => 4],
                ['v' => $no.' catatan', 's' => 4],
                ['v' => '', 's' => 4],
                ['v' => '', 's' => 4],
                ['f' => "SUM(G2:G{$lastDataRow})", 's' => 13],
                ['f' => "SUM(H2:H{$lastDataRow})", 's' => 13],
            ];
            $sheetRows[] = [
                ['v' => '', 's' => 4],
                ['v' => 'SALDO BERSIH', 's' => 4],
                ['v' => '', 's' => 4],
                ['v' => 'Pemasukan - Pengeluaran', 's' => 4],
                ['v' => '', 's' => 4],
                ['v' => '', 's' => 4],
                ['f' => "G{$totalRowNum}-H{$totalRowNum}", 's' => 13],
                ['v' => '', 's' => 4],
            ];
        }

        return [
            'name' => 'Pemasukan & Pengeluaran',
            'freeze_row' => 1,
            'auto_filter' => "A1:H{$lastDataRow}",
            'col_widths' => [6, 13, 14, 24, 34, 15, 17, 17],
            'rows' => $sheetRows,
        ];
    }

    /**
     * Mengekspor data pelanggan & ringkasan pivot per segmen serta wilayah ke workbook Excel (.xlsx).
     *
     * @param  Collection<int, Customer>  $customers
     */
    public static function downloadCustomersWorkbook(Collection $customers): StreamedResponse
    {
        $headers = [
            ['v' => 'Nama Pelanggan', 's' => 1],
            ['v' => 'Nomor WhatsApp', 's' => 1],
            ['v' => 'Desa / Kecamatan', 's' => 1],
            ['v' => 'Segmen', 's' => 1],
            ['v' => 'Total Pesanan', 's' => 1],
            ['v' => 'Total Transaksi (Rp)', 's' => 1],
            ['v' => 'Pesanan Terakhir', 's' => 1],
        ];

        $rows = [$headers];
        $segmentCounts = ['Loyal' => [0, 0, 0], 'Aktif' => [0, 0, 0], 'Baru / Follow-Up' => [0, 0, 0]];
        $areaStats = [];

        foreach ($customers as $c) {
            $area = trim((string) $c->service_area) !== '' ? trim((string) $c->service_area) : 'Ambil Sendiri di Depot';
            $totalOrders = (int) $c->total_orders;
            $totalSpent = (int) $c->total_spent;
            $segment = $totalOrders >= 10 ? 'Loyal' : ($totalOrders >= 3 ? 'Aktif' : 'Baru / Follow-Up');
            $lastAt = $c->last_order_at ? Carbon::parse($c->last_order_at)->format('Y-m-d') : '-';

            $rows[] = [
                ['v' => (string) $c->name, 's' => 2],
                ['v' => (string) $c->phone, 'type' => 's', 's' => 2],
                ['v' => $area, 's' => 2],
                ['v' => $segment, 's' => 2],
                ['v' => $totalOrders, 'type' => 'n', 's' => 3],
                ['v' => $totalSpent, 'type' => 'n', 's' => 3],
                ['v' => $lastAt, 's' => 2],
            ];

            $segmentCounts[$segment][0]++;
            $segmentCounts[$segment][1] += $totalOrders;
            $segmentCounts[$segment][2] += $totalSpent;

            if (! isset($areaStats[$area])) {
                $areaStats[$area] = ['count' => 0, 'orders' => 0, 'spent' => 0];
            }
            $areaStats[$area]['count']++;
            $areaStats[$area]['orders'] += $totalOrders;
            $areaStats[$area]['spent'] += $totalSpent;
        }

        $lastRow = max(2, count($rows));

        // Sheet 2: Pivot Area & Segmen
        $pivotRows = [
            [['v' => 'LAPORAN PIVOT PELANGGAN TOYA+', 's' => 7]],
            [['v' => 'Terhubung otomatis ke sheet Data Pelanggan dengan formula Excel', 's' => 9]],
            [],
            [['v' => '1. Pivot Segmen Loyalitas', 's' => 8], ['v' => '', 's' => 8], ['v' => '', 's' => 8], ['v' => '', 's' => 8], ['v' => '', 's' => 8]],
            [
                ['v' => 'Segmen', 's' => 1],
                ['v' => 'Jumlah Pelanggan', 's' => 1],
                ['v' => 'Total Pesanan', 's' => 1],
                ['v' => 'Total Transaksi (Rp)', 's' => 1],
                ['v' => 'Kontribusi (%)', 's' => 1],
            ],
        ];

        $segStartRow = 6;
        $r = $segStartRow;
        $segNames = array_keys($segmentCounts);
        $segTotalRow = $segStartRow + count($segNames);

        foreach ($segNames as $segName) {
            $stat = $segmentCounts[$segName];
            $grandSpent = max(1, array_sum(array_column($segmentCounts, 2)));
            $share = array_sum(array_column($segmentCounts, 2)) > 0 ? round($stat[2] / $grandSpent, 4) : 0;

            $pivotRows[] = [
                ['v' => $segName, 's' => 2],
                ['type' => 'f', 'f' => "COUNTIF('Data Pelanggan'!\$D\$2:\$D\${$lastRow}, A{$r})", 'v' => $stat[0], 's' => 3],
                ['type' => 'f', 'f' => "SUMIF('Data Pelanggan'!\$D\$2:\$D\${$lastRow}, A{$r}, 'Data Pelanggan'!\$E\$2:\$E\${$lastRow})", 'v' => $stat[1], 's' => 3],
                ['type' => 'f', 'f' => "SUMIF('Data Pelanggan'!\$D\$2:\$D\${$lastRow}, A{$r}, 'Data Pelanggan'!\$F\$2:\$F\${$lastRow})", 'v' => $stat[2], 's' => 3],
                ['type' => 'f', 'f' => "IFERROR(D{$r}/\$D\${$segTotalRow}, 0)", 'v' => $share, 's' => 6],
            ];
            $r++;
        }

        $segEndRow = $segTotalRow - 1;
        $pivotRows[] = [
            ['v' => 'Total Keseluruhan', 's' => 4],
            ['type' => 'f', 'f' => "SUM(B{$segStartRow}:B{$segEndRow})", 'v' => array_sum(array_column($segmentCounts, 0)), 's' => 5],
            ['type' => 'f', 'f' => "SUM(C{$segStartRow}:C{$segEndRow})", 'v' => array_sum(array_column($segmentCounts, 1)), 's' => 5],
            ['type' => 'f', 'f' => "SUM(D{$segStartRow}:D{$segEndRow})", 'v' => array_sum(array_column($segmentCounts, 2)), 's' => 5],
            ['type' => 'f', 'f' => "IFERROR(D{$segTotalRow}/D{$segTotalRow}, 0)", 'v' => $customers->isEmpty() ? 0 : 1, 's' => 10],
        ];

        $pivotRows[] = [];
        $pivotRows[] = [['v' => '2. Pivot Pelanggan per Area / Desa', 's' => 8], ['v' => '', 's' => 8], ['v' => '', 's' => 8], ['v' => '', 's' => 8], ['v' => '', 's' => 8]];
        $pivotRows[] = [
            ['v' => 'Desa / Kecamatan', 's' => 1],
            ['v' => 'Jumlah Pelanggan', 's' => 1],
            ['v' => 'Total Pesanan', 's' => 1],
            ['v' => 'Total Transaksi (Rp)', 's' => 1],
            ['v' => 'Kontribusi (%)', 's' => 1],
        ];

        uasort($areaStats, fn (array $a, array $b): int => $b['spent'] <=> $a['spent']);
        $areaStartRow = count($pivotRows) + 1;
        $ar = $areaStartRow;
        $areaCount = count($areaStats);
        $areaTotalRow = $areaStartRow + max(1, $areaCount);
        $totalAreaSpent = max(1, array_sum(array_column($areaStats, 'spent')));

        if (empty($areaStats)) {
            $pivotRows[] = [
                ['v' => '-', 's' => 2],
                ['v' => 0, 'type' => 'n', 's' => 3],
                ['v' => 0, 'type' => 'n', 's' => 3],
                ['v' => 0, 'type' => 'n', 's' => 3],
                ['v' => 0, 'type' => 'n', 's' => 6],
            ];
        } else {
            foreach ($areaStats as $areaName => $st) {
                $share = array_sum(array_column($areaStats, 'spent')) > 0 ? round($st['spent'] / $totalAreaSpent, 4) : 0;
                $pivotRows[] = [
                    ['v' => $areaName, 's' => 2],
                    ['type' => 'f', 'f' => "COUNTIF('Data Pelanggan'!\$C\$2:\$C\${$lastRow}, A{$ar})", 'v' => $st['count'], 's' => 3],
                    ['type' => 'f', 'f' => "SUMIF('Data Pelanggan'!\$C\$2:\$C\${$lastRow}, A{$ar}, 'Data Pelanggan'!\$E\$2:\$E\${$lastRow})", 'v' => $st['orders'], 's' => 3],
                    ['type' => 'f', 'f' => "SUMIF('Data Pelanggan'!\$C\$2:\$C\${$lastRow}, A{$ar}, 'Data Pelanggan'!\$F\$2:\$F\${$lastRow})", 'v' => $st['spent'], 's' => 3],
                    ['type' => 'f', 'f' => "IFERROR(D{$ar}/\$D\${$areaTotalRow}, 0)", 'v' => $share, 's' => 6],
                ];
                $ar++;
            }
        }

        $areaEndRow = $areaTotalRow - 1;
        $pivotRows[] = [
            ['v' => 'Total Keseluruhan', 's' => 4],
            ['type' => 'f', 'f' => "SUM(B{$areaStartRow}:B{$areaEndRow})", 'v' => array_sum(array_column($areaStats, 'count')), 's' => 5],
            ['type' => 'f', 'f' => "SUM(C{$areaStartRow}:C{$areaEndRow})", 'v' => array_sum(array_column($areaStats, 'orders')), 's' => 5],
            ['type' => 'f', 'f' => "SUM(D{$areaStartRow}:D{$areaEndRow})", 'v' => array_sum(array_column($areaStats, 'spent')), 's' => 5],
            ['type' => 'f', 'f' => "IFERROR(D{$areaTotalRow}/D{$areaTotalRow}, 0)", 'v' => empty($areaStats) ? 0 : 1, 's' => 10],
        ];

        $filename = 'pelanggan-pivot-toya-'.now()->format('Ymd-His').'.xlsx';

        ActivityLog::record('pelanggan', 'Ekspor Pelanggan Excel & Pivot', 'Mengunduh data pelanggan & laporan pivot Excel (.xlsx).');

        return XlsxWorkbookExporter::streamDownload($filename, [
            [
                'name' => 'Data Pelanggan',
                'freeze_row' => 1,
                'auto_filter' => "A1:G{$lastRow}",
                'col_widths' => [26, 18, 28, 18, 15, 22, 18],
                'rows' => $rows,
            ],
            [
                'name' => 'Pivot Area & Segmen',
                'freeze_row' => 0,
                'col_widths' => [32, 18, 16, 22, 16],
                'rows' => $pivotRows,
            ],
        ]);
    }

    /**
     * Menyeragamkan baris pesanan dan pengeluaran agar siap dipakai Pivot Table Excel.
     *
     * @param  Collection<int, Order>  $orders
     * @param  Collection<int, Expense>  $expenses
     * @return array<int, array<string, mixed>>
     */
    private static function buildTransactionRows(Collection $orders, Collection $expenses): array
    {
        $rows = [];

        foreach ($orders as $ord) {
            $dt = $ord->created_at ?: now();
            $mNum = (int) $dt->month;
            $isCancelled = $ord->status === 'dibatalkan';

            $qtyIsi = (int) $ord->qty_isi_ulang;
            $qtyBaru = (int) $ord->qty_galon_baru;
            $totalQty = max((int) $ord->quantity, $qtyIsi + $qtyBaru);
            if ($qtyIsi === 0 && $qtyBaru === 0 && $totalQty > 0) {
                if ($ord->product_type === 'galon_baru') {
                    $qtyBaru = $totalQty;
                } else {
                    $qtyIsi = $totalQty;
                }
            }

            $productLabel = match ($ord->product_type) {
                'galon_baru' => 'Beli Kemasan',
                'campuran' => 'Campuran',
                default => 'Isi Ulang',
            };

            $orderReceivable = (int) $ord->remainingReceivable();
            $orderPaid = max(0, (int) $ord->total - $orderReceivable);

            $rows[] = [
                'sort_at' => $dt->format('Y-m-d H:i:s'),
                'date' => $dt->format('Y-m-d'),
                'year' => (int) $dt->year,
                'month_num' => $mNum,
                'month_label' => self::MONTH_LABELS[$mNum] ?? '01 - Januari',
                'kind' => 'Pemasukan',
                'order_number' => (string) $ord->order_number,
                'description' => (string) $ord->customer_name,
                'phone' => (string) $ord->customer_phone,
                'area' => (string) ($ord->service_area ?: 'Depot TOYA'),
                'product' => $productLabel,
                'qty_isi' => $qtyIsi,
                'qty_baru' => $qtyBaru,
                'qty_total' => $totalQty,
                'shipping' => (int) $ord->shipping_cost,
                'nominal' => (int) $ord->total,
                'income' => $orderPaid,
                'receivable' => $orderReceivable,
                'expense' => 0,
                'method_or_cat' => $ord->paymentMethodLabel(),
                'pay_status' => $isCancelled ? 'Dibatalkan' : $ord->paymentStatusLabel(),
                'source' => $ord->orderSourceLabel(),
                'delivery' => $ord->deliveryMethodLabel(),
                'is_cancelled' => $isCancelled,
            ];
        }

        foreach ($expenses as $exp) {
            $dt = $exp->expense_date ?: now();
            $mNum = (int) $dt->month;
            $amount = (int) $exp->amount;

            $rows[] = [
                'sort_at' => $dt->format('Y-m-d 23:59:59'),
                'date' => $dt->format('Y-m-d'),
                'year' => (int) $dt->year,
                'month_num' => $mNum,
                'month_label' => self::MONTH_LABELS[$mNum] ?? '01 - Januari',
                'kind' => 'Pengeluaran',
                'order_number' => 'EXP-'.$exp->id,
                'description' => (string) ($exp->description ?: $exp->categoryLabel()),
                'phone' => '-',
                'area' => '-',
                'product' => '-',
                'qty_isi' => 0,
                'qty_baru' => 0,
                'qty_total' => 0,
                'shipping' => 0,
                'nominal' => -$amount,
                'income' => 0,
                'receivable' => 0,
                'expense' => $amount,
                'method_or_cat' => $exp->categoryLabel(),
                'pay_status' => 'Pengeluaran',
                'source' => $exp->created_by ?: 'Admin',
                'delivery' => '-',
                'is_cancelled' => false,
            ];
        }

        usort($rows, fn (array $a, array $b): int => strcmp($b['sort_at'], $a['sort_at']));

        return $rows;
    }

    /**
     * Sheet 1: Tabel transaksi mentah yang bersih dan siap langsung dibuat Pivot Table Excel.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<string, mixed>
     */
    private static function buildRawDataSheet(array $rows, int $lastDataRow): array
    {
        $headers = [
            'Tanggal',
            'Tahun',
            'Bulan',
            'Jenis',
            'Nomor Order',
            'Keterangan / Pelanggan',
            'No. WhatsApp',
            'Desa / Kecamatan',
            'Produk',
            'Isi Ulang (Galon)',
            'Beli Kemasan (Galon)',
            'Total Galon',
            'Ongkos Kirim (Rp)',
            'Nominal (Rp)',
            'Pemasukan (Rp)',
            'Piutang (Rp)',
            'Pengeluaran (Rp)',
            'Metode / Kategori',
            'Status Bayar',
            'Sumber Pesanan',
            'Antar / Ambil',
        ];

        $sheetRows = [
            array_map(fn (string $h): array => ['v' => $h, 's' => 1], $headers),
        ];

        foreach ($rows as $row) {
            $sheetRows[] = [
                ['v' => $row['date'], 's' => 2],
                ['v' => $row['year'], 'type' => 'n', 's' => 2],
                ['v' => $row['month_label'], 's' => 2],
                ['v' => $row['kind'], 's' => 2],
                ['v' => $row['order_number'], 's' => 2],
                ['v' => $row['description'], 's' => 2],
                ['v' => $row['phone'], 'type' => 's', 's' => 2],
                ['v' => $row['area'], 's' => 2],
                ['v' => $row['product'], 's' => 2],
                ['v' => $row['qty_isi'], 'type' => 'n', 's' => 3],
                ['v' => $row['qty_baru'], 'type' => 'n', 's' => 3],
                ['v' => $row['qty_total'], 'type' => 'n', 's' => 3],
                ['v' => $row['shipping'], 'type' => 'n', 's' => 3],
                ['v' => $row['nominal'], 'type' => 'n', 's' => 3],
                ['v' => $row['income'], 'type' => 'n', 's' => 3],
                ['v' => $row['receivable'], 'type' => 'n', 's' => 3],
                ['v' => $row['expense'], 'type' => 'n', 's' => 3],
                ['v' => $row['method_or_cat'], 's' => 2],
                ['v' => $row['pay_status'], 's' => 2],
                ['v' => $row['source'], 's' => 2],
                ['v' => $row['delivery'], 's' => 2],
            ];
        }

        return [
            'name' => 'Data Transaksi',
            'freeze_row' => 1,
            'auto_filter' => "A1:U{$lastDataRow}",
            'col_widths' => [13, 8, 16, 13, 20, 26, 16, 22, 14, 16, 18, 12, 16, 16, 16, 16, 16, 24, 16, 18, 20],
            'rows' => $sheetRows,
        ];
    }

    /**
     * Sheet 2: Laporan Pivot Rekap Bulanan (terhubung dengan formula COUNTIFS/SUMIFS ke Data Transaksi).
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<string, mixed>
     */
    private static function buildMonthlyPivotSheet(array $rows, int $lastDataRow, string $dateFrom, string $dateTo): array
    {
        $monthlyAgg = [];
        foreach (self::MONTH_LABELS as $mNum => $label) {
            $monthlyAgg[$label] = [
                'tx_count' => 0,
                'qty_isi' => 0,
                'qty_baru' => 0,
                'qty_total' => 0,
                'income' => 0,
                'piutang' => 0,
                'expense' => 0,
            ];
        }

        foreach ($rows as $row) {
            $lbl = $row['month_label'];
            if (! isset($monthlyAgg[$lbl])) {
                continue;
            }
            if ($row['kind'] === 'Pemasukan') {
                if (! $row['is_cancelled']) {
                    $monthlyAgg[$lbl]['tx_count']++;
                    $monthlyAgg[$lbl]['qty_isi'] += (int) $row['qty_isi'];
                    $monthlyAgg[$lbl]['qty_baru'] += (int) $row['qty_baru'];
                    $monthlyAgg[$lbl]['qty_total'] += (int) $row['qty_total'];
                    $monthlyAgg[$lbl]['income'] += (int) $row['income'];
                    $monthlyAgg[$lbl]['piutang'] += (int) $row['receivable'];
                }
            } else {
                $monthlyAgg[$lbl]['expense'] += (int) $row['expense'];
            }
        }

        $sheetRows = [
            [['v' => 'LAPORAN PIVOT REKAP BULANAN TOYA+', 's' => 7]],
            [['v' => "Periode: {$dateFrom} s/d {$dateTo} — Sumber dinamis: sheet 'Data Transaksi'", 's' => 9]],
            [],
            [['v' => 'Ringkasan Arus Kas & Penjualan Galon per Bulan', 's' => 8]],
            [
                ['v' => 'Bulan', 's' => 1],
                ['v' => 'Transaksi Masuk', 's' => 1],
                ['v' => 'Isi Ulang (Galon)', 's' => 1],
                ['v' => 'Beli Kemasan (Galon)', 's' => 1],
                ['v' => 'Total Galon', 's' => 1],
                ['v' => 'Pemasukan (Rp)', 's' => 1],
                ['v' => 'Piutang (Rp)', 's' => 1],
                ['v' => 'Pengeluaran (Rp)', 's' => 1],
                ['v' => 'Laba Bersih Kas (Rp)', 's' => 1],
                ['v' => 'Laba Setelah Piutang (Rp)', 's' => 1],
                ['v' => 'Margin (%)', 's' => 1],
            ],
        ];

        $totalTx = 0;
        $totalIsi = 0;
        $totalBaru = 0;
        $totalGalon = 0;
        $totalIncome = 0;
        $totalPiutang = 0;
        $totalExpense = 0;

        $r = 6;
        foreach ($monthlyAgg as $monthLabel => $m) {
            $profit = $m['income'] - $m['expense'];
            $profitAfterReceivable = ($m['income'] + $m['piutang']) - $m['expense'];
            $margin = $m['income'] > 0 ? round($profit / $m['income'], 4) : 0;

            $totalTx += $m['tx_count'];
            $totalIsi += $m['qty_isi'];
            $totalBaru += $m['qty_baru'];
            $totalGalon += $m['qty_total'];
            $totalIncome += $m['income'];
            $totalPiutang += $m['piutang'];
            $totalExpense += $m['expense'];

            $sheetRows[] = [
                ['v' => $monthLabel, 's' => 2],
                ['type' => 'f', 'f' => "COUNTIFS('Data Transaksi'!\$C\$2:\$C\${$lastDataRow}, A{$r}, 'Data Transaksi'!\$D\$2:\$D\${$lastDataRow}, \"Pemasukan\", 'Data Transaksi'!\$S\$2:\$S\${$lastDataRow}, \"<>Dibatalkan\")", 'v' => $m['tx_count'], 's' => 3],
                ['type' => 'f', 'f' => "SUMIFS('Data Transaksi'!\$J\$2:\$J\${$lastDataRow}, 'Data Transaksi'!\$C\$2:\$C\${$lastDataRow}, A{$r}, 'Data Transaksi'!\$D\$2:\$D\${$lastDataRow}, \"Pemasukan\", 'Data Transaksi'!\$S\$2:\$S\${$lastDataRow}, \"<>Dibatalkan\")", 'v' => $m['qty_isi'], 's' => 3],
                ['type' => 'f', 'f' => "SUMIFS('Data Transaksi'!\$K\$2:\$K\${$lastDataRow}, 'Data Transaksi'!\$C\$2:\$C\${$lastDataRow}, A{$r}, 'Data Transaksi'!\$D\$2:\$D\${$lastDataRow}, \"Pemasukan\", 'Data Transaksi'!\$S\$2:\$S\${$lastDataRow}, \"<>Dibatalkan\")", 'v' => $m['qty_baru'], 's' => 3],
                ['type' => 'f', 'f' => "SUM(C{$r}:D{$r})", 'v' => $m['qty_total'], 's' => 3],
                ['type' => 'f', 'f' => "SUMIFS('Data Transaksi'!\$O\$2:\$O\${$lastDataRow}, 'Data Transaksi'!\$C\$2:\$C\${$lastDataRow}, A{$r}, 'Data Transaksi'!\$S\$2:\$S\${$lastDataRow}, \"<>Dibatalkan\")", 'v' => $m['income'], 's' => 3],
                ['type' => 'f', 'f' => "SUMIFS('Data Transaksi'!\$P\$2:\$P\${$lastDataRow}, 'Data Transaksi'!\$C\$2:\$C\${$lastDataRow}, A{$r}, 'Data Transaksi'!\$S\$2:\$S\${$lastDataRow}, \"<>Dibatalkan\")", 'v' => $m['piutang'], 's' => 3],
                ['type' => 'f', 'f' => "SUMIFS('Data Transaksi'!\$Q\$2:\$Q\${$lastDataRow}, 'Data Transaksi'!\$C\$2:\$C\${$lastDataRow}, A{$r})", 'v' => $m['expense'], 's' => 3],
                ['type' => 'f', 'f' => "F{$r}-H{$r}", 'v' => $profit, 's' => 11],
                ['type' => 'f', 'f' => "(F{$r}+G{$r})-H{$r}", 'v' => $profitAfterReceivable, 's' => 11],
                ['type' => 'f', 'f' => "IFERROR(I{$r}/F{$r}, 0)", 'v' => $margin, 's' => 6],
            ];
            $r++;
        }

        $totalProfit = $totalIncome - $totalExpense;
        $totalProfitAfterReceivable = ($totalIncome + $totalPiutang) - $totalExpense;
        $totalMargin = $totalIncome > 0 ? round($totalProfit / $totalIncome, 4) : 0;

        $sheetRows[] = [
            ['v' => 'TOTAL KESELURUHAN', 's' => 4],
            ['type' => 'f', 'f' => 'SUM(B6:B17)', 'v' => $totalTx, 's' => 5],
            ['type' => 'f', 'f' => 'SUM(C6:C17)', 'v' => $totalIsi, 's' => 5],
            ['type' => 'f', 'f' => 'SUM(D6:D17)', 'v' => $totalBaru, 's' => 5],
            ['type' => 'f', 'f' => 'SUM(E6:E17)', 'v' => $totalGalon, 's' => 5],
            ['type' => 'f', 'f' => 'SUM(F6:F17)', 'v' => $totalIncome, 's' => 5],
            ['type' => 'f', 'f' => 'SUM(G6:G17)', 'v' => $totalPiutang, 's' => 5],
            ['type' => 'f', 'f' => 'SUM(H6:H17)', 'v' => $totalExpense, 's' => 5],
            ['type' => 'f', 'f' => 'F18-H18', 'v' => $totalProfit, 's' => 5],
            ['type' => 'f', 'f' => '(F18+G18)-H18', 'v' => $totalProfitAfterReceivable, 's' => 5],
            ['type' => 'f', 'f' => 'IFERROR(I18/F18, 0)', 'v' => $totalMargin, 's' => 10],
        ];

        return [
            'name' => 'Pivot Rekap Bulanan',
            'freeze_row' => 5,
            'col_widths' => [18, 16, 17, 20, 14, 18, 18, 18, 18, 22, 13],
            'rows' => $sheetRows,
        ];
    }

    /**
     * Sheet 3: Laporan Pivot multi-dimensi (Produk, Metode Pembayaran x Status, Sumber, & Kategori Pengeluaran).
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<string, mixed>
     */
    private static function buildAnalyticsPivotSheet(array $rows, int $lastDataRow, string $dateFrom, string $dateTo): array
    {
        $productBuckets = [
            'Isi Ulang' => ['count' => 0, 'gallons' => 0, 'amount' => 0],
            'Beli Kemasan' => ['count' => 0, 'gallons' => 0, 'amount' => 0],
            'Campuran' => ['count' => 0, 'gallons' => 0, 'amount' => 0],
        ];
        $paymentBuckets = [
            'Bayar di Tempat (COD)' => ['count' => 0, 'lunas' => 0, 'belum' => 0, 'total' => 0],
            'Tunai di Depot' => ['count' => 0, 'lunas' => 0, 'belum' => 0, 'total' => 0],
            'Transfer Bank' => ['count' => 0, 'lunas' => 0, 'belum' => 0, 'total' => 0],
            'QRIS' => ['count' => 0, 'lunas' => 0, 'belum' => 0, 'total' => 0],
            'Bayar Nanti / Piutang' => ['count' => 0, 'lunas' => 0, 'belum' => 0, 'total' => 0],
        ];
        $sourceBuckets = [
            'Website TOYA+' => ['count' => 0, 'gallons' => 0, 'amount' => 0],
            'WhatsApp' => ['count' => 0, 'gallons' => 0, 'amount' => 0],
            'Pembelian Langsung' => ['count' => 0, 'gallons' => 0, 'amount' => 0],
        ];
        $expenseBuckets = [];
        foreach (Expense::CATEGORIES as $catLabel) {
            $expenseBuckets[$catLabel] = ['count' => 0, 'amount' => 0];
        }

        foreach ($rows as $row) {
            if ($row['kind'] === 'Pemasukan') {
                if ($row['is_cancelled']) {
                    continue;
                }
                $prod = $row['product'];
                if (isset($productBuckets[$prod])) {
                    $productBuckets[$prod]['count']++;
                    $productBuckets[$prod]['gallons'] += (int) $row['qty_total'];
                    $productBuckets[$prod]['amount'] += (int) $row['nominal'];
                }

                $pm = $row['method_or_cat'];
                if (isset($paymentBuckets[$pm])) {
                    $paymentBuckets[$pm]['count']++;
                    $paymentBuckets[$pm]['total'] += (int) $row['nominal'];
                    $paymentBuckets[$pm]['lunas'] += (int) $row['income'];
                    $paymentBuckets[$pm]['belum'] += (int) $row['receivable'];
                }

                $src = $row['source'];
                if (isset($sourceBuckets[$src])) {
                    $sourceBuckets[$src]['count']++;
                    $sourceBuckets[$src]['gallons'] += (int) $row['qty_total'];
                    $sourceBuckets[$src]['amount'] += (int) $row['nominal'];
                }
            } else {
                $cat = $row['method_or_cat'];
                if (! isset($expenseBuckets[$cat])) {
                    $expenseBuckets[$cat] = ['count' => 0, 'amount' => 0];
                }
                $expenseBuckets[$cat]['count']++;
                $expenseBuckets[$cat]['amount'] += (int) $row['expense'];
            }
        }

        $sheetRows = [
            [['v' => 'LAPORAN PIVOT ANALISIS PENJUALAN & PENGELUARAN', 's' => 7]],
            [['v' => "Periode: {$dateFrom} s/d {$dateTo}", 's' => 9]],
            [],
        ];

        // 1. Pivot Produk
        $sheetRows[] = [['v' => '1. Pivot Penjualan per Produk', 's' => 8]];
        $sheetRows[] = [
            ['v' => 'Jenis Produk', 's' => 1],
            ['v' => 'Jumlah Order', 's' => 1],
            ['v' => 'Total Galon', 's' => 1],
            ['v' => 'Total Pemasukan (Rp)', 's' => 1],
            ['v' => 'Porsi (%)', 's' => 1],
        ];
        $pStart = count($sheetRows) + 1;
        $pTotalRow = $pStart + count($productBuckets);
        $pSumAmount = max(1, array_sum(array_column($productBuckets, 'amount')));
        $pr = $pStart;

        foreach ($productBuckets as $prodName => $st) {
            $share = array_sum(array_column($productBuckets, 'amount')) > 0 ? round($st['amount'] / $pSumAmount, 4) : 0;
            $sheetRows[] = [
                ['v' => $prodName, 's' => 2],
                ['type' => 'f', 'f' => "COUNTIFS('Data Transaksi'!\$I\$2:\$I\${$lastDataRow}, A{$pr}, 'Data Transaksi'!\$D\$2:\$D\${$lastDataRow}, \"Pemasukan\", 'Data Transaksi'!\$S\$2:\$S\${$lastDataRow}, \"<>Dibatalkan\")", 'v' => $st['count'], 's' => 3],
                ['type' => 'f', 'f' => "SUMIFS('Data Transaksi'!\$L\$2:\$L\${$lastDataRow}, 'Data Transaksi'!\$I\$2:\$I\${$lastDataRow}, A{$pr}, 'Data Transaksi'!\$D\$2:\$D\${$lastDataRow}, \"Pemasukan\", 'Data Transaksi'!\$S\$2:\$S\${$lastDataRow}, \"<>Dibatalkan\")", 'v' => $st['gallons'], 's' => 3],
                ['type' => 'f', 'f' => "SUMIFS('Data Transaksi'!\$N\$2:\$N\${$lastDataRow}, 'Data Transaksi'!\$I\$2:\$I\${$lastDataRow}, A{$pr}, 'Data Transaksi'!\$D\$2:\$D\${$lastDataRow}, \"Pemasukan\", 'Data Transaksi'!\$S\$2:\$S\${$lastDataRow}, \"<>Dibatalkan\")", 'v' => $st['amount'], 's' => 3],
                ['type' => 'f', 'f' => "IFERROR(D{$pr}/\$D\${$pTotalRow}, 0)", 'v' => $share, 's' => 6],
            ];
            $pr++;
        }
        $pEnd = $pTotalRow - 1;
        $sheetRows[] = [
            ['v' => 'Total Penjualan Produk', 's' => 4],
            ['type' => 'f', 'f' => "SUM(B{$pStart}:B{$pEnd})", 'v' => array_sum(array_column($productBuckets, 'count')), 's' => 5],
            ['type' => 'f', 'f' => "SUM(C{$pStart}:C{$pEnd})", 'v' => array_sum(array_column($productBuckets, 'gallons')), 's' => 5],
            ['type' => 'f', 'f' => "SUM(D{$pStart}:D{$pEnd})", 'v' => array_sum(array_column($productBuckets, 'amount')), 's' => 5],
            ['type' => 'f', 'f' => "IFERROR(D{$pTotalRow}/D{$pTotalRow}, 0)", 'v' => array_sum(array_column($productBuckets, 'amount')) > 0 ? 1 : 0, 's' => 10],
        ];

        // 2. Pivot Metode Pembayaran x Status Bayar
        $sheetRows[] = [];
        $sheetRows[] = [['v' => '2. Pivot Metode Pembayaran x Status Bayar', 's' => 8]];
        $sheetRows[] = [
            ['v' => 'Metode Pembayaran', 's' => 1],
            ['v' => 'Jumlah Order', 's' => 1],
            ['v' => 'Sudah Lunas (Rp)', 's' => 1],
            ['v' => 'Belum Lunas (Rp)', 's' => 1],
            ['v' => 'Total Pemasukan (Rp)', 's' => 1],
            ['v' => 'Porsi (%)', 's' => 1],
        ];
        $pmStart = count($sheetRows) + 1;
        $pmTotalRow = $pmStart + count($paymentBuckets);
        $pmSumTotal = max(1, array_sum(array_column($paymentBuckets, 'total')));
        $pmr = $pmStart;

        foreach ($paymentBuckets as $pmName => $st) {
            $share = array_sum(array_column($paymentBuckets, 'total')) > 0 ? round($st['total'] / $pmSumTotal, 4) : 0;
            $sheetRows[] = [
                ['v' => $pmName, 's' => 2],
                ['type' => 'f', 'f' => "COUNTIFS('Data Transaksi'!\$R\$2:\$R\${$lastDataRow}, A{$pmr}, 'Data Transaksi'!\$D\$2:\$D\${$lastDataRow}, \"Pemasukan\", 'Data Transaksi'!\$S\$2:\$S\${$lastDataRow}, \"<>Dibatalkan\")", 'v' => $st['count'], 's' => 3],
                ['type' => 'f', 'f' => "SUMIFS('Data Transaksi'!\$O\$2:\$O\${$lastDataRow}, 'Data Transaksi'!\$R\$2:\$R\${$lastDataRow}, A{$pmr}, 'Data Transaksi'!\$D\$2:\$D\${$lastDataRow}, \"Pemasukan\", 'Data Transaksi'!\$S\$2:\$S\${$lastDataRow}, \"Sudah Lunas\")", 'v' => $st['lunas'], 's' => 3],
                ['type' => 'f', 'f' => "E{$pmr}-C{$pmr}", 'v' => $st['belum'], 's' => 3],
                ['type' => 'f', 'f' => "SUMIFS('Data Transaksi'!\$N\$2:\$N\${$lastDataRow}, 'Data Transaksi'!\$R\$2:\$R\${$lastDataRow}, A{$pmr}, 'Data Transaksi'!\$D\$2:\$D\${$lastDataRow}, \"Pemasukan\", 'Data Transaksi'!\$S\$2:\$S\${$lastDataRow}, \"<>Dibatalkan\")", 'v' => $st['total'], 's' => 11],
                ['type' => 'f', 'f' => "IFERROR(E{$pmr}/\$E\${$pmTotalRow}, 0)", 'v' => $share, 's' => 6],
            ];
            $pmr++;
        }
        $pmEnd = $pmTotalRow - 1;
        $sheetRows[] = [
            ['v' => 'Total Metode Bayar', 's' => 4],
            ['type' => 'f', 'f' => "SUM(B{$pmStart}:B{$pmEnd})", 'v' => array_sum(array_column($paymentBuckets, 'count')), 's' => 5],
            ['type' => 'f', 'f' => "SUM(C{$pmStart}:C{$pmEnd})", 'v' => array_sum(array_column($paymentBuckets, 'lunas')), 's' => 5],
            ['type' => 'f', 'f' => "SUM(D{$pmStart}:D{$pmEnd})", 'v' => array_sum(array_column($paymentBuckets, 'belum')), 's' => 5],
            ['type' => 'f', 'f' => "SUM(E{$pmStart}:E{$pmEnd})", 'v' => array_sum(array_column($paymentBuckets, 'total')), 's' => 5],
            ['type' => 'f', 'f' => "IFERROR(E{$pmTotalRow}/E{$pmTotalRow}, 0)", 'v' => array_sum(array_column($paymentBuckets, 'total')) > 0 ? 1 : 0, 's' => 10],
        ];

        // 3. Pivot Sumber Pesanan
        $sheetRows[] = [];
        $sheetRows[] = [['v' => '3. Pivot Sumber Pesanan', 's' => 8]];
        $sheetRows[] = [
            ['v' => 'Sumber Pesanan', 's' => 1],
            ['v' => 'Jumlah Order', 's' => 1],
            ['v' => 'Total Galon', 's' => 1],
            ['v' => 'Total Pemasukan (Rp)', 's' => 1],
            ['v' => 'Porsi (%)', 's' => 1],
        ];
        $srcStart = count($sheetRows) + 1;
        $srcTotalRow = $srcStart + count($sourceBuckets);
        $srcSumAmt = max(1, array_sum(array_column($sourceBuckets, 'amount')));
        $sr = $srcStart;

        foreach ($sourceBuckets as $srcName => $st) {
            $share = array_sum(array_column($sourceBuckets, 'amount')) > 0 ? round($st['amount'] / $srcSumAmt, 4) : 0;
            $sheetRows[] = [
                ['v' => $srcName, 's' => 2],
                ['type' => 'f', 'f' => "COUNTIFS('Data Transaksi'!\$T\$2:\$T\${$lastDataRow}, A{$sr}, 'Data Transaksi'!\$D\$2:\$D\${$lastDataRow}, \"Pemasukan\", 'Data Transaksi'!\$S\$2:\$S\${$lastDataRow}, \"<>Dibatalkan\")", 'v' => $st['count'], 's' => 3],
                ['type' => 'f', 'f' => "SUMIFS('Data Transaksi'!\$L\$2:\$L\${$lastDataRow}, 'Data Transaksi'!\$T\$2:\$T\${$lastDataRow}, A{$sr}, 'Data Transaksi'!\$D\$2:\$D\${$lastDataRow}, \"Pemasukan\", 'Data Transaksi'!\$S\$2:\$S\${$lastDataRow}, \"<>Dibatalkan\")", 'v' => $st['gallons'], 's' => 3],
                ['type' => 'f', 'f' => "SUMIFS('Data Transaksi'!\$N\$2:\$N\${$lastDataRow}, 'Data Transaksi'!\$T\$2:\$T\${$lastDataRow}, A{$sr}, 'Data Transaksi'!\$D\$2:\$D\${$lastDataRow}, \"Pemasukan\", 'Data Transaksi'!\$S\$2:\$S\${$lastDataRow}, \"<>Dibatalkan\")", 'v' => $st['amount'], 's' => 3],
                ['type' => 'f', 'f' => "IFERROR(D{$sr}/\$D\${$srcTotalRow}, 0)", 'v' => $share, 's' => 6],
            ];
            $sr++;
        }
        $srcEnd = $srcTotalRow - 1;
        $sheetRows[] = [
            ['v' => 'Total Sumber Pesanan', 's' => 4],
            ['type' => 'f', 'f' => "SUM(B{$srcStart}:B{$srcEnd})", 'v' => array_sum(array_column($sourceBuckets, 'count')), 's' => 5],
            ['type' => 'f', 'f' => "SUM(C{$srcStart}:C{$srcEnd})", 'v' => array_sum(array_column($sourceBuckets, 'gallons')), 's' => 5],
            ['type' => 'f', 'f' => "SUM(D{$srcStart}:D{$srcEnd})", 'v' => array_sum(array_column($sourceBuckets, 'amount')), 's' => 5],
            ['type' => 'f', 'f' => "IFERROR(D{$srcTotalRow}/D{$srcTotalRow}, 0)", 'v' => array_sum(array_column($sourceBuckets, 'amount')) > 0 ? 1 : 0, 's' => 10],
        ];

        // 4. Pivot Kategori Pengeluaran
        $sheetRows[] = [];
        $sheetRows[] = [['v' => '4. Pivot Pengeluaran Operasional per Kategori', 's' => 8]];
        $sheetRows[] = [
            ['v' => 'Kategori Pengeluaran', 's' => 1],
            ['v' => 'Jumlah Catatan', 's' => 1],
            ['v' => 'Total Pengeluaran (Rp)', 's' => 1],
            ['v' => 'Porsi (%)', 's' => 1],
        ];
        $exStart = count($sheetRows) + 1;
        $exTotalRow = $exStart + count($expenseBuckets);
        $exSumAmt = max(1, array_sum(array_column($expenseBuckets, 'amount')));
        $er = $exStart;

        foreach ($expenseBuckets as $catName => $st) {
            $share = array_sum(array_column($expenseBuckets, 'amount')) > 0 ? round($st['amount'] / $exSumAmt, 4) : 0;
            $sheetRows[] = [
                ['v' => $catName, 's' => 2],
                ['type' => 'f', 'f' => "COUNTIFS('Data Transaksi'!\$R\$2:\$R\${$lastDataRow}, A{$er}, 'Data Transaksi'!\$D\$2:\$D\${$lastDataRow}, \"Pengeluaran\")", 'v' => $st['count'], 's' => 3],
                ['type' => 'f', 'f' => "SUMIFS('Data Transaksi'!\$Q\$2:\$Q\${$lastDataRow}, 'Data Transaksi'!\$R\$2:\$R\${$lastDataRow}, A{$er}, 'Data Transaksi'!\$D\$2:\$D\${$lastDataRow}, \"Pengeluaran\")", 'v' => $st['amount'], 's' => 3],
                ['type' => 'f', 'f' => "IFERROR(C{$er}/\$C\${$exTotalRow}, 0)", 'v' => $share, 's' => 6],
            ];
            $er++;
        }
        $exEnd = $exTotalRow - 1;
        $sheetRows[] = [
            ['v' => 'Total Pengeluaran', 's' => 4],
            ['type' => 'f', 'f' => "SUM(B{$exStart}:B{$exEnd})", 'v' => array_sum(array_column($expenseBuckets, 'count')), 's' => 5],
            ['type' => 'f', 'f' => "SUM(C{$exStart}:C{$exEnd})", 'v' => array_sum(array_column($expenseBuckets, 'amount')), 's' => 5],
            ['type' => 'f', 'f' => "IFERROR(C{$exTotalRow}/C{$exTotalRow}, 0)", 'v' => array_sum(array_column($expenseBuckets, 'amount')) > 0 ? 1 : 0, 's' => 10],
        ];

        return [
            'name' => 'Pivot Produk & Bayar',
            'freeze_row' => 0,
            'col_widths' => [34, 16, 19, 19, 21, 14],
            'rows' => $sheetRows,
        ];
    }
}
