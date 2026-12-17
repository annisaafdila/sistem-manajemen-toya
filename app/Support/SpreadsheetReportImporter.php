<?php

namespace App\Support;

use App\Models\Expense;
use App\Models\InventoryItem;
use App\Models\Order;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use ZipArchive;

class SpreadsheetReportImporter
{
    private const MAX_GALLON_QTY_PER_ROW = 100000;

    private const MAX_SHIPPING_PER_ROW = 10000000;

    private const MAX_AMOUNT_PER_ROW = 500000000;

    /**
     * Membaca dan memetakan file spreadsheet (.csv, .txt, atau .xlsx) ke baris transaksi terstruktur.
     *
     * @return array{
     *     format_label: string,
     *     columns_summary: string,
     *     rows: array<int, array<string, mixed>>,
     *     skipped_rows: int,
     *     income_count: int,
     *     expense_count: int,
     *     estimated_income: int,
     *     estimated_expense: int,
     *     total_gallons: int,
     *     primary_year: int,
     *     date_min: ?string,
     *     date_max: ?string,
     *     warnings: array<int, string>
     * }
     */
    public static function parseFile(string $path, string $originalName = 'spreadsheet.csv', string $forcedType = 'auto'): array
    {
        $rawRows = self::extractRawRows($path, $originalName);
        if (empty($rawRows)) {
            return self::emptyResult(['File spreadsheet kosong atau tidak memiliki baris data.']);
        }

        $headerInfo = self::resolveHeaderAndRows($rawRows, $originalName);
        $columnMap = $headerInfo['map'];
        $dataRows = $headerInfo['data_rows'];
        $warnings = $headerInfo['warnings'];

        $priceIsiUlang = Order::currentPriceIsiUlang();
        $priceGalonBaru = Order::currentPriceGalonBaru();

        $fileLooksLikeExpenses = self::containsAny(strtolower($originalName), ['pengeluaran', 'expense', 'biaya', 'beban', 'kas_keluar', 'kas keluar', 'operasional']);
        $hasExpenseAmountCol = isset($columnMap['expense_amount']);
        $hasIncomeAmountCol = isset($columnMap['income_amount']);
        $hasGallonCol = isset($columnMap['qty_isi_ulang']) || isset($columnMap['qty_galon_baru']) || isset($columnMap['quantity']);

        $sheetIsExpenseOnly = ($hasExpenseAmountCol && ! $hasIncomeAmountCol && ! $hasGallonCol)
            || ($fileLooksLikeExpenses && ! $hasGallonCol && ! $hasIncomeAmountCol);

        $parsedRows = [];
        $skippedRows = 0;
        $incomeCount = 0;
        $expenseCount = 0;
        $customerCount = 0;
        $estimatedIncome = 0;
        $estimatedExpense = 0;
        $totalGallons = 0;
        $yearCounts = [];
        $dateMin = null;
        $dateMax = null;

        foreach ($dataRows as $offset => $row) {
            if (self::isBlankRow($row)) {
                continue;
            }

            $rowNumber = $headerInfo['data_start_row'] + $offset;
            $parsed = self::parseSingleRow($row, $columnMap, $priceIsiUlang, $priceGalonBaru, $rowNumber, $warnings, $forcedType, $sheetIsExpenseOnly, $fileLooksLikeExpenses);

            if ($parsed === null) {
                $skippedRows++;

                continue;
            }

            $parsedRows[] = $parsed;

            if ($parsed['kind'] === 'customer') {
                $customerCount++;
            } elseif ($parsed['kind'] === 'expense') {
                $expenseCount++;
                $estimatedExpense += (int) $parsed['amount'];
                $yr = (int) Carbon::parse($parsed['date_str'])->year;
                $yearCounts[$yr] = ($yearCounts[$yr] ?? 0) + 1;
            } else {
                $incomeCount++;
                $estimatedIncome += (int) $parsed['total'];
                $totalGallons += (int) $parsed['total_qty'];
                $yr = (int) Carbon::parse($parsed['date_str'])->year;
                $yearCounts[$yr] = ($yearCounts[$yr] ?? 0) + 1;

                if ($dateMin === null || $parsed['date_str'] < $dateMin) {
                    $dateMin = $parsed['date_str'];
                }
                if ($dateMax === null || $parsed['date_str'] > $dateMax) {
                    $dateMax = $parsed['date_str'];
                }
            }
        }

        $primaryYear = (int) now()->year;
        if (! empty($yearCounts)) {
            arsort($yearCounts);
            $primaryYear = (int) array_key_first($yearCounts);
        }

        return [
            'format_label' => self::describeFormat($columnMap, $incomeCount, $expenseCount, $customerCount),
            'columns_summary' => self::describeMappedColumns($columnMap),
            'rows' => $parsedRows,
            'skipped_rows' => $skippedRows,
            'income_count' => $incomeCount,
            'expense_count' => $expenseCount,
            'customer_count' => $customerCount,
            'estimated_income' => $estimatedIncome,
            'estimated_expense' => $estimatedExpense,
            'total_gallons' => $totalGallons,
            'primary_year' => $primaryYear,
            'date_min' => $dateMin,
            'date_max' => $dateMax,
            'warnings' => array_values(array_unique($warnings)),
        ];
    }

    /**
     * Mengekstrak seluruh baris mentah dari CSV, TXT, atau XLSX.
     *
     * @return array<int, array<int, string>>
     */
    private static function extractRawRows(string $path, string $originalName): array
    {
        if (! is_readable($path)) {
            return [];
        }

        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if ($ext === 'xlsx' || self::looksLikeZipFile($path)) {
            return self::readXlsxRows($path);
        }

        return self::readCsvRows($path);
    }

    private static function looksLikeZipFile(string $path): bool
    {
        $fh = @fopen($path, 'rb');
        if (! $fh) {
            return false;
        }
        $magic = fread($fh, 4);
        fclose($fh);

        return $magic === "PK\x03\x04";
    }

    /**
     * @return array<int, array<int, string>>
     */
    private static function readCsvRows(string $path): array
    {
        $handle = @fopen($path, 'r');
        if (! $handle) {
            return [];
        }

        $sampleLines = [];
        for ($i = 0; $i < 5; $i++) {
            $line = fgets($handle);
            if ($line === false) {
                break;
            }
            $cleaned = self::stripBom(trim($line));
            if ($cleaned === '' || preg_match('/^sep\s*=\s*([,;\t|])$/i', $cleaned, $sepMatch)) {
                if (isset($sepMatch[1])) {
                    $explicitDelimiter = $sepMatch[1];
                }

                continue;
            }
            $sampleLines[] = $cleaned;
        }

        if (empty($sampleLines)) {
            fclose($handle);

            return [];
        }

        $firstSample = $sampleLines[0];
        $delimiter = $explicitDelimiter ?? self::detectCsvDelimiter($firstSample);

        rewind($handle);
        $rows = [];
        $lineIndex = 0;

        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            if ($lineIndex === 0 && isset($row[0])) {
                $row[0] = self::stripBom((string) $row[0]);
                if (count($row) === 1 && preg_match('/^sep\s*=\s*[,;\t|]$/i', trim((string) $row[0]))) {
                    $lineIndex++;

                    continue;
                }
            }

            $normalizedRow = array_map(
                fn ($cell): string => self::cleanCellText((string) $cell),
                $row
            );

            if (! self::isBlankRow($normalizedRow)) {
                $rows[] = $normalizedRow;
            }
            $lineIndex++;
        }

        fclose($handle);

        return $rows;
    }

    private static function detectCsvDelimiter(string $sampleLine): string
    {
        $candidates = [
            ';' => substr_count($sampleLine, ';'),
            ',' => substr_count($sampleLine, ','),
            "\t" => substr_count($sampleLine, "\t"),
        ];
        arsort($candidates);
        $best = array_key_first($candidates);

        return ($best !== null && $candidates[$best] > 0) ? $best : ',';
    }

    /**
     * Membaca sheet pertama pada workbook Excel .xlsx tanpa dependensi eksternal.
     *
     * @return array<int, array<int, string>>
     */
    private static function readXlsxRows(string $path): array
    {
        if (! class_exists(ZipArchive::class)) {
            return [];
        }

        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            return [];
        }

        $sharedStrings = [];
        $sharedXmlStr = $zip->getFromName('xl/sharedStrings.xml');
        if ($sharedXmlStr !== false) {
            $sharedXml = @simplexml_load_string($sharedXmlStr);
            if ($sharedXml) {
                $sharedXml->registerXPathNamespace('main', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
                $items = $sharedXml->si ?? $sharedXml->xpath('//main:si') ?: [];
                foreach ($items as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string) $si->t;
                    } elseif (isset($si->r)) {
                        $parts = '';
                        foreach ($si->r as $run) {
                            $parts .= (string) ($run->t ?? '');
                        }
                        $sharedStrings[] = $parts;
                    } else {
                        $sharedStrings[] = '';
                    }
                }
            }
        }

        $sheetPath = self::resolveFirstSheetPath($zip);
        $sheetXmlStr = $zip->getFromName($sheetPath);
        $zip->close();

        if ($sheetXmlStr === false) {
            return [];
        }

        $sheetXml = @simplexml_load_string($sheetXmlStr);
        if (! $sheetXml || ! isset($sheetXml->sheetData->row)) {
            return [];
        }

        $rows = [];
        foreach ($sheetXml->sheetData->row as $xmlRow) {
            $cells = [];
            $fallbackCol = 0;

            foreach ($xmlRow->c as $cell) {
                $ref = (string) ($cell['r'] ?? '');
                $colIdx = $fallbackCol;
                if ($ref !== '' && preg_match('/^([A-Z]+)\d+$/i', $ref, $colMatch)) {
                    $colIdx = self::excelColToIndex($colMatch[1]);
                }

                $type = (string) ($cell['t'] ?? '');
                $val = '';

                if ($type === 's') {
                    $idx = (int) ($cell->v ?? 0);
                    $val = $sharedStrings[$idx] ?? '';
                } elseif ($type === 'inlineStr') {
                    $val = isset($cell->is->t) ? (string) $cell->is->t : '';
                    if ($val === '' && isset($cell->is->r)) {
                        foreach ($cell->is->r as $run) {
                            $val .= (string) ($run->t ?? '');
                        }
                    }
                } elseif ($type === 'b') {
                    $val = ((string) ($cell->v ?? '0')) === '1' ? '1' : '0';
                } else {
                    $val = (string) ($cell->v ?? '');
                }

                while (count($cells) <= $colIdx) {
                    $cells[] = '';
                }
                $cells[$colIdx] = self::cleanCellText($val);
                $fallbackCol = $colIdx + 1;
            }

            if (! self::isBlankRow($cells)) {
                $rows[] = $cells;
            }
        }

        return $rows;
    }

    private static function resolveFirstSheetPath(ZipArchive $zip): string
    {
        $workbookStr = $zip->getFromName('xl/workbook.xml');
        $relsStr = $zip->getFromName('xl/_rels/workbook.xml.rels');

        if ($workbookStr !== false && $relsStr !== false) {
            $wb = @simplexml_load_string($workbookStr);
            $rels = @simplexml_load_string($relsStr);

            if ($wb && $rels && isset($wb->sheets->sheet[0])) {
                $attrs = $wb->sheets->sheet[0]->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
                $firstRid = (string) ($attrs['id'] ?? '');
                if ($firstRid !== '') {
                    foreach ($rels->Relationship as $rel) {
                        if ((string) ($rel['Id'] ?? '') === $firstRid) {
                            $target = ltrim((string) ($rel['Target'] ?? ''), '/');
                            if (! str_starts_with($target, 'xl/')) {
                                $target = 'xl/'.$target;
                            }
                            if ($zip->locateName($target) !== false) {
                                return $target;
                            }
                        }
                    }
                }
            }
        }

        return 'xl/worksheets/sheet1.xml';
    }

    private static function excelColToIndex(string $letters): int
    {
        $letters = strtoupper($letters);
        $len = strlen($letters);
        $col = 0;
        for ($i = 0; $i < $len; $i++) {
            $col = ($col * 26) + (ord($letters[$i]) - ord('A') + 1);
        }

        return max(0, $col - 1);
    }

    /**
     * Memetakan kolom dari baris header maupun heuristik konten jika header tidak dikenali.
     *
     * @param  array<int, array<int, string>>  $rawRows
     * @return array{
     *     map: array<string, int>,
     *     data_rows: array<int, array<int, string>>,
     *     data_start_row: int,
     *     warnings: array<int, string>
     * }
     */
    private static function resolveHeaderAndRows(array $rawRows): array
    {
        $firstRow = $rawRows[0];
        $hasHeader = ! self::looksLikeDataRow($firstRow);
        $sampleRows = array_slice($rawRows, $hasHeader ? 1 : 0, 20);
        $warnings = [];

        $map = [];
        $ignoredCols = [];
        if ($hasHeader) {
            foreach ($firstRow as $colIdx => $headerCell) {
                $field = self::matchHeaderField($headerCell, self::columnSamples($sampleRows, $colIdx));
                if (in_array($field, ['row_index', 'ignored'], true)) {
                    $ignoredCols[$colIdx] = true;
                } elseif ($field !== null && ! isset($map[$field])) {
                    $map[$field] = $colIdx;
                }
            }
        }

        // Validasi keamanan: jangan sampai kolom No. HP dianggap kolom jumlah galon
        foreach (['qty_isi_ulang', 'qty_galon_baru', 'quantity'] as $qtyField) {
            if (! isset($map[$qtyField])) {
                continue;
            }
            $colIdx = $map[$qtyField];
            $samples = self::columnSamples($sampleRows, $colIdx);
            if (self::samplesContainPhoneNumbers($samples)) {
                unset($map[$qtyField]);
                if (! isset($map['customer_phone'])) {
                    $map['customer_phone'] = $colIdx;
                }
                $warnings[] = 'Kolom terdeteksi berisi nomor HP sehingga dipetakan sebagai No. WhatsApp, bukan jumlah galon.';
            }
        }

        $dataRows = $hasHeader ? array_slice($rawRows, 1) : $rawRows;
        $dataStartRow = $hasHeader ? 2 : 1;

        $isMasterCustomerSheet = $hasHeader
            && (isset($map['customer_code']) || isset($map['customer_name']))
            && ! isset($map['date'])
            && ! isset($map['total'])
            && ! isset($map['expense_amount'])
            && ! isset($map['income_amount'])
            && ! isset($map['qty_isi_ulang'])
            && ! isset($map['qty_galon_baru'])
            && ! isset($map['quantity'])
            && (isset($map['gender']) || isset($map['address']) || isset($map['customer_phone']));

        // Jika masih ada kolom penting yang belum terpetakan, jalankan inferensi dari isi data
        $needsInference = ! $isMasterCustomerSheet && (
            empty($map)
            || (! isset($map['customer_name']) && ! isset($map['description_or_customer']) && ! isset($map['notes']))
            || (! isset($map['qty_isi_ulang']) && ! isset($map['qty_galon_baru']) && ! isset($map['quantity']) && ! isset($map['total']) && ! isset($map['expense_amount']) && ! isset($map['income_amount']))
        );

        if ($needsInference && ! empty($sampleRows)) {
            $map = self::inferColumnsFromSamples($sampleRows, $map, $ignoredCols);
        }

        return [
            'map' => $map,
            'data_rows' => $dataRows,
            'data_start_row' => $dataStartRow,
            'warnings' => $warnings,
        ];
    }

    private static function looksLikeDataRow(array $row): bool
    {
        $headerMatches = 0;
        foreach ($row as $cell) {
            $norm = self::normalizeHeader($cell);
            if ($norm !== '' && self::matchHeaderField($cell, []) !== null) {
                $headerMatches++;
            }
        }
        if ($headerMatches >= 2) {
            return false;
        }

        foreach ($row as $cell) {
            $trimmed = trim($cell);
            if (preg_match('/^(ORD|TY)-\d+/i', $trimmed) || preg_match('/^\d{4}-\d{2}-\d{2}/', $trimmed) || self::looksLikePhoneNumber($trimmed)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, string>  $samples
     */
    private static function matchHeaderField(string $rawHeader, array $samples): ?string
    {
        $norm = self::normalizeHeader($rawHeader);
        if ($norm === '') {
            return null;
        }

        if (in_array($norm, ['no', 'no urut', 'nomor', 'nomor urut', 'urut'], true) || trim($rawHeader) === '#') {
            return 'row_index';
        }

        // 1. Pengenal unik transaksi & kode master
        if (self::containsAny($norm, ['id pelanggan', 'kode pelanggan', 'id customer', 'kode customer', 'customer id', 'customer code', 'no pelanggan', 'nomor pelanggan'])) {
            return 'customer_code';
        }
        if (self::containsAny($norm, ['kode barang', 'kode produk', 'kode item', 'product code', 'item code', 'sku'])) {
            return 'product_code';
        }
        if (in_array($norm, ['id', 'kode', 'pelanggan', 'customer'], true) && (self::samplesMatchRegex($samples, '/^(CU|PLG)[-\s]?\d+$/i') || empty($samples))) {
            return 'customer_code';
        }
        if (in_array($norm, ['id', 'kode'], true) && ! self::samplesMatchRegex($samples, '/^TY-\d{2,4}$/i') && self::samplesMatchRegex($samples, '/^[A-Z0-9][A-Z0-9._-]{1,19}$/i')) {
            return 'customer_code';
        }
        if (in_array($norm, ['kode', 'barang', 'produk', 'item'], true) && self::samplesMatchRegex($samples, '/^TY-\d{2,4}$/i')) {
            return 'product_code';
        }
        if (self::containsAny($norm, ['nomor order', 'no order', 'nomor pesanan', 'no pesanan', 'order number', 'order no', 'kode order', 'kode pesanan', 'id pesanan', 'id order', 'order id', 'no transaksi', 'nomor transaksi'])) {
            return 'order_number';
        }
        if (in_array($norm, ['order', 'pesanan', 'kode'], true) && self::samplesMatchRegex($samples, '/^(ORD-|TY-\d{6,}|TY-[A-Z0-9]+-[A-Z0-9]+)/i')) {
            return 'order_number';
        }
        if (self::containsAny($norm, ['nomor nota', 'no nota', 'invoice number', 'invoice', 'nota'])) {
            return 'invoice_number';
        }

        // 2. Tanggal transaksi
        if (self::containsAny($norm, ['tanggal', 'tgl', 'date', 'waktu transaksi', 'waktu order', 'created at', 'waktu'])) {
            return 'date';
        }

        // 3. Kontak / Nomor WhatsApp & Jenis Kelamin (wajib dicek lebih awal agar tidak tertukar)
        if (
            self::containsAny($norm, ['nomor whatsapp', 'no whatsapp', 'whatsapp', 'nomor wa', 'no wa', 'nomor hp', 'no hp', 'no telepon', 'nomor telepon', 'nomor telpon', 'no telpon', 'telepon', 'telpon', 'telp', 'no telp', 'customer phone', 'phone', 'kontak'])
            || in_array($norm, ['wa', 'hp'], true)
        ) {
            return 'customer_phone';
        }
        if (self::containsAny($norm, ['jenis kelamin', 'kelamin', 'gender']) || $norm === 'jk') {
            return 'gender';
        }

        // 4. Jenis arus kas vs produk
        if (self::containsAny($norm, ['jenis transaksi', 'tipe transaksi', 'arus kas', 'jenis arus kas', 'tipe arus kas', 'pos transaksi', 'mutasi', 'd/k', 'debet kredit', 'tipe pengeluaran', 'jenis pengeluaran'])) {
            return 'entry_type';
        }
        if (in_array($norm, ['jenis', 'tipe', 'pos', 'kategori transaksi'], true)) {
            foreach ($samples as $sample) {
                $s = strtolower(trim($sample));
                if (self::containsAny($s, ['pemasukan', 'pengeluaran', 'masuk', 'keluar', 'income', 'expense', 'biaya', 'beban', 'debet', 'kredit'])) {
                    return 'entry_type';
                }
            }

            return 'product';
        }

        if ($norm === 'metode kategori') {
            return 'payment_method';
        }
        if (self::containsAny($norm, ['kategori pengeluaran', 'kategori biaya', 'pos pengeluaran', 'kategori'])) {
            return 'expense_category';
        }

        // 5. Kolom gabungan Keterangan / Pelanggan pada ekspor Arus Kas
        if (self::containsAny($norm, ['keterangan pelanggan', 'keterangan nama pelanggan'])) {
            return 'description_or_customer';
        }

        // 6. Rincian produk & kuantitas
        if (self::containsAny($norm, ['isi ulang'])) {
            return self::samplesLookNumeric($samples) || empty($samples) ? 'qty_isi_ulang' : 'product';
        }
        if (self::containsAny($norm, ['beli kemasan', 'galon baru', 'beli galon', 'kemasan'])) {
            return self::samplesLookNumeric($samples) || empty($samples) ? 'qty_galon_baru' : 'product';
        }
        if (in_array($norm, ['satuan', 'unit'], true)) {
            return 'ignored';
        }
        if (self::containsAny($norm, ['harga beli', 'harga modal', 'total harga beli', 'total beli', 'total modal', 'hpp', 'keuntungan', 'profit', 'laba'])) {
            return 'ignored';
        }
        if (self::containsAny($norm, ['total jumlah pesanan', 'total order'])) {
            return 'ignored';
        }
        if (in_array($norm, ['q', 'qty', 'kuantitas', 'quantity', 'jumlah', 'galon'], true) || self::containsAny($norm, ['jumlah galon', 'total galon', 'total qty', 'total quantity', 'kuantitas', 'quantity', 'qty'])) {
            return 'quantity';
        }

        // 7. Nominal, harga, ongkir
        // 7a. Kolom NOMINAL PENGELUARAN KHUSUS
        if (self::containsAny($norm, ['pengeluaran', 'kas keluar', 'total pengeluaran', 'jumlah pengeluaran', 'nominal pengeluaran', 'biaya', 'total biaya', 'jumlah biaya', 'beban', 'kredit', 'credit', 'expense', 'expenses']) || in_array($norm, ['out', 'keluar', 'kredit', 'cr'], true)) {
            return 'expense_amount';
        }

        // 7b. Kolom NOMINAL PEMASUKAN KHUSUS
        if (self::containsAny($norm, ['pemasukan', 'kas masuk', 'total pemasukan', 'jumlah pemasukan', 'nominal pemasukan', 'penjualan', 'total penjualan', 'penerimaan', 'debet', 'debit', 'omzet', 'omset', 'pendapatan']) || in_array($norm, ['in', 'masuk', 'debit', 'debet', 'dr'], true)) {
            return 'income_amount';
        }

        if (! str_contains($norm, 'total') && self::containsAny($norm, ['harga jual', 'harga satuan', 'unit price', 'harga per galon', 'harga', 'tarif'])) {
            return 'unit_price';
        }
        if (self::containsAny($norm, ['ongkos kirim', 'ongkir', 'biaya kirim', 'biaya antar', 'shipping cost', 'shipping'])) {
            return 'shipping_cost';
        }
        if (self::containsAny($norm, ['status bayar', 'status pembayaran', 'payment status', 'status lunas'])) {
            return 'payment_status';
        }
        if (self::containsAny($norm, ['metode pengiriman', 'antar ambil', 'pengiriman', 'pengantaran', 'delivery method', 'delivery', 'layanan', 'antar'])) {
            return 'delivery_method';
        }
        if (self::containsAny($norm, ['nama kurir', 'nama pengantar', 'nama petugas', 'nama driver', 'kurir', 'pengantar', 'driver'])) {
            return 'courier_name';
        }
        if (self::containsAny($norm, ['metode pembayaran', 'metode bayar', 'cara bayar', 'payment method', 'metode kategori', 'jenis pembayaran', 'pembayaran', 'bayar', 'metode'])) {
            if ($norm === 'bayar' && self::samplesAreCurrencyIntegers($samples)) {
                return 'total';
            }

            return 'payment_method';
        }
        if (self::containsAny($norm, ['status pesanan', 'status order', 'order status', 'status'])) {
            return 'order_status';
        }
        if (self::containsAny($norm, ['sumber pesanan', 'sumber order', 'sumber', 'order source', 'channel'])) {
            return 'order_source';
        }
        if (self::containsAny($norm, ['desa kecamatan', 'area layanan', 'kecamatan', 'desa', 'area', 'wilayah', 'dusun'])) {
            return 'service_area';
        }
        if (self::containsAny($norm, ['alamat lengkap', 'alamat', 'address'])) {
            return 'address';
        }
        if (self::containsAny($norm, ['nama barang', 'nama produk', 'jenis produk', 'tipe produk', 'produk', 'product', 'barang', 'pesanan', 'item', 'varian'])) {
            return 'product';
        }
        if (self::containsAny($norm, ['total harga jual', 'total jual', 'total penjualan', 'total pembayaran', 'total bayar', 'total harga', 'harga total', 'total transaksi', 'total nominal', 'jumlah bayar', 'nilai transaksi', 'tagihan', 'subtotal', 'nominal', 'amount', 'total'])) {
            return 'total';
        }
        if (self::containsAny($norm, ['nama customer', 'customer name', 'nama pelanggan', 'pelanggan', 'customer', 'pembeli', 'pemesan'])) {
            return 'customer_name';
        }
        if ($norm === 'nama' || str_starts_with($norm, 'nama ')) {
            $hasCourierSamples = false;
            foreach ($samples as $s) {
                if (self::containsAny(strtolower($s), ['eko', 'kurir', 'pengantar', 'driver'])) {
                    $hasCourierSamples = true;
                    break;
                }
            }
            if ($hasCourierSamples) {
                return 'courier_name';
            }

            $hasExpenseSamples = false;
            foreach ($samples as $s) {
                if (self::isKnownExpenseCategory($s) || self::containsAny(strtolower($s), ['bensin', 'listrik', 'gaji', 'filter', 'tangki', 'tutup', 'tisu', 'servis', 'service', 'pulsa', 'kuota', 'operasional', 'biaya'])) {
                    $hasExpenseSamples = true;
                    break;
                }
            }

            return $hasExpenseSamples ? 'notes' : 'customer_name';
        }
        if (self::containsAny($norm, ['catatan', 'notes', 'note', 'keterangan', 'deskripsi', 'uraian', 'keperluan', 'nama pengeluaran', 'nama biaya', 'remark'])) {
            return 'notes';
        }

        return null;
    }

    /**
     * Memetakan kolom yang belum dikenali dari contoh nilai baris data.
     *
     * @param  array<int, array<int, string>>  $sampleRows
     * @param  array<string, int>  $existingMap
     * @param  array<int, bool>  $ignoredCols
     * @return array<string, int>
     */
    private static function inferColumnsFromSamples(array $sampleRows, array $existingMap, array $ignoredCols = []): array
    {
        $maxCols = 0;
        foreach ($sampleRows as $row) {
            $maxCols = max($maxCols, count($row));
        }

        $usedCols = array_flip($existingMap);
        $map = $existingMap;

        for ($col = 0; $col < $maxCols; $col++) {
            if (isset($usedCols[$col]) || isset($ignoredCols[$col])) {
                continue;
            }
            $samples = self::columnSamples($sampleRows, $col);
            if (empty($samples)) {
                continue;
            }

            if (! isset($map['date']) && self::samplesLookLikeDates($samples)) {
                $map['date'] = $col;
                $usedCols[$col] = true;

                continue;
            }
            if (! isset($map['customer_code']) && self::samplesMatchRegex($samples, '/^(CU|PLG)-\d+$/i')) {
                $map['customer_code'] = $col;
                $usedCols[$col] = true;

                continue;
            }
            if (! isset($map['product_code']) && self::samplesMatchRegex($samples, '/^TY-\d{2,4}$/i')) {
                $map['product_code'] = $col;
                $usedCols[$col] = true;

                continue;
            }
            if (! isset($map['order_number']) && self::samplesMatchRegex($samples, '/^(ORD-|TY-\d{6,}|TY-[A-Z0-9]+-[A-Z0-9]+)/i')) {
                $map['order_number'] = $col;
                $usedCols[$col] = true;

                continue;
            }
            if (! isset($map['customer_phone']) && self::samplesContainPhoneNumbers($samples)) {
                $map['customer_phone'] = $col;
                $usedCols[$col] = true;

                continue;
            }
            if (! isset($map['entry_type']) && self::samplesContainAny($samples, ['pemasukan', 'pengeluaran', 'masuk', 'keluar', 'income', 'expense', 'biaya', 'beban', 'debet', 'kredit'])) {
                $map['entry_type'] = $col;
                $usedCols[$col] = true;

                continue;
            }
            if (! isset($map['expense_category']) && self::samplesContainAny($samples, ['isi ulang tangki', 'stok air', 'upah dan antar', 'bensin', 'bahan dan kemasan', 'bahan baku', 'perawatan alat', 'perawatan', 'listrik', 'gaji', 'operasional'])) {
                $map['expense_category'] = $col;
                $usedCols[$col] = true;

                continue;
            }
            if (! isset($map['product']) && self::samplesContainAny($samples, ['isi ulang', 'beli kemasan', 'galon baru'])) {
                $map['product'] = $col;
                $usedCols[$col] = true;

                continue;
            }
            if (! isset($map['delivery_method']) && self::samplesContainAny($samples, ['diantar', 'ambil sendiri', 'antar'])) {
                $map['delivery_method'] = $col;
                $usedCols[$col] = true;

                continue;
            }
            if (! isset($map['payment_method']) && self::samplesContainAny($samples, ['cod', 'tunai', 'transfer', 'qris', 'piutang'])) {
                $map['payment_method'] = $col;
                $usedCols[$col] = true;

                continue;
            }
            if (! isset($map['order_status']) && self::samplesContainAny($samples, ['lunas', 'belum dibayar', 'selesai', 'diproses', 'dibatalkan'])) {
                $map['order_status'] = $col;
                $usedCols[$col] = true;

                continue;
            }
            if (! isset($map['quantity']) && ! isset($map['qty_isi_ulang']) && self::samplesAreSmallIntegers($samples)) {
                $map['quantity'] = $col;
                $usedCols[$col] = true;

                continue;
            }
            if (! isset($map['total']) && self::samplesAreCurrencyIntegers($samples)) {
                $map['total'] = $col;
                $usedCols[$col] = true;

                continue;
            }
            if (! isset($map['customer_name']) && ! self::samplesLookNumeric($samples) && ! self::samplesMatchRegex($samples, '/^(CU|PLG|TY)-\d+$/i')) {
                $map['customer_name'] = $col;
                $usedCols[$col] = true;
            }
        }

        return $map;
    }

    /**
     * @param  array<int, string>  $row
     * @param  array<string, int>  $map
     * @param  array<int, string>  $warnings
     * @return ?array<string, mixed>
     */
    private static function parseSingleRow(
        array $row,
        array $map,
        int $priceIsiUlang,
        int $priceGalonBaru,
        int $rowNumber,
        array &$warnings,
        string $forcedType = 'auto',
        bool $sheetIsExpenseOnly = false,
        bool $fileLooksLikeExpenses = false
    ): ?array {
        $rawDate = self::cell($row, $map, 'date');
        $orderDate = self::parseDate($rawDate);

        $rawExpenseAmountStr = self::cell($row, $map, 'expense_amount');
        $rawIncomeAmountStr = self::cell($row, $map, 'income_amount');
        $rawTotalStr = self::cell($row, $map, 'total');

        $parsedExpenseAmount = $rawExpenseAmountStr !== '' ? abs(self::parseMoneySigned($rawExpenseAmountStr)) : 0;
        $parsedIncomeAmount = $rawIncomeAmountStr !== '' ? abs(self::parseMoneySigned($rawIncomeAmountStr)) : 0;
        $parsedTotalSigned = $rawTotalStr !== '' ? self::parseMoneySigned($rawTotalStr) : 0;

        $rawEntryType = strtolower(self::cell($row, $map, 'entry_type'));
        $rawCategory = self::cell($row, $map, 'expense_category');

        $rawQtyIsi = self::cell($row, $map, 'qty_isi_ulang');
        $rawQtyBaru = self::cell($row, $map, 'qty_galon_baru');
        $rawQtyGeneric = self::cell($row, $map, 'quantity');
        $hasGallonQty = ((int) preg_replace('/\D+/', '', $rawQtyIsi) > 0)
            || ((int) preg_replace('/\D+/', '', $rawQtyBaru) > 0)
            || ((int) preg_replace('/\D+/', '', $rawQtyGeneric) > 0);

        $rowCombinedText = strtolower(implode(' ', $row));

        $isExplicitIncome = ($rawEntryType !== '' && self::containsAny($rawEntryType, ['pemasukan', 'masuk', 'income', 'penjualan', 'order', 'debet', 'debit', 'in']))
            || ($parsedIncomeAmount > 0 && $parsedExpenseAmount === 0);

        $isExpense = false;

        if ($forcedType === 'expenses' || $forcedType === 'expense' || $forcedType === 'pengeluaran') {
            $isExpense = true;
            if ($parsedExpenseAmount > 0) {
                $parsedTotalSigned = $parsedExpenseAmount;
            } elseif ($parsedTotalSigned === 0 && $parsedIncomeAmount > 0) {
                $parsedTotalSigned = $parsedIncomeAmount;
            }
        } elseif ($forcedType === 'sales' || $forcedType === 'income' || $forcedType === 'pemasukan' || $forcedType === 'orders') {
            $isExpense = false;
            if ($parsedIncomeAmount > 0) {
                $parsedTotalSigned = $parsedIncomeAmount;
            } elseif ($parsedTotalSigned === 0 && $parsedExpenseAmount > 0) {
                $parsedTotalSigned = $parsedExpenseAmount;
            }
        } elseif ($forcedType === 'customers') {
            return self::parseCustomerRow($row, $map, $rowNumber);
        } else {
            // Deteksi otomatis pintar:
            if ($parsedExpenseAmount > 0 && $parsedIncomeAmount === 0) {
                $isExpense = true;
                $parsedTotalSigned = $parsedExpenseAmount;
            } elseif ($parsedIncomeAmount > 0 && $parsedExpenseAmount === 0) {
                $isExpense = false;
                $parsedTotalSigned = $parsedIncomeAmount;
            } elseif ($rawEntryType !== '' && self::containsAny($rawEntryType, ['pengeluaran', 'keluar', 'expense', 'biaya', 'beban', 'kredit', 'credit', 'out'])) {
                $isExpense = true;
                if ($parsedExpenseAmount > 0) {
                    $parsedTotalSigned = $parsedExpenseAmount;
                }
            } elseif ($isExplicitIncome) {
                $isExpense = false;
            } elseif ($parsedTotalSigned < 0) {
                $isExpense = true;
            } elseif ($sheetIsExpenseOnly || $fileLooksLikeExpenses) {
                $isExpense = ! $hasGallonQty;
                if ($parsedExpenseAmount > 0) {
                    $parsedTotalSigned = $parsedExpenseAmount;
                }
            } else {
                $hasExpenseKeyword = self::containsAny($rowCombinedText, [
                    'pengeluaran', 'kas keluar', 'biaya operasional', 'beban operasional',
                    'beli bensin', 'isi tangki', 'bayar listrik', 'listrik pln', 'tutup galon',
                    'segel galon', 'tisu galon', 'gaji kurir', 'gaji karyawan', 'upah kurir',
                    'servis dinamo', 'ganti filter', 'sediment filter', 'membran ro', 'perawatan mesin',
                ]);
                $hasCategoryMatch = self::isKnownExpenseCategory($rawCategory)
                    || self::isKnownExpenseCategory(self::cell($row, $map, 'notes'))
                    || self::isKnownExpenseCategory(self::cell($row, $map, 'product'));

                if (($hasExpenseKeyword || $hasCategoryMatch) && ! $hasGallonQty) {
                    $isExpense = true;
                    if ($parsedExpenseAmount > 0) {
                        $parsedTotalSigned = $parsedExpenseAmount;
                    }
                }
            }
        }

        $isCustomerSheet = ! isset($map['total'])
            && ! isset($map['expense_amount'])
            && ! isset($map['income_amount'])
            && ! isset($map['qty_isi_ulang'])
            && ! isset($map['qty_galon_baru'])
            && ! isset($map['quantity'])
            && (isset($map['customer_code']) || isset($map['customer_name']));

        if ($isCustomerSheet) {
            return self::parseCustomerRow($row, $map, $rowNumber);
        }

        if ($isExpense) {
            return self::parseExpenseRow($row, $map, $orderDate, $rawCategory, $parsedTotalSigned, $rowNumber, $warnings);
        }

        $incomeRow = self::parseIncomeRow($row, $map, $orderDate, $priceIsiUlang, $priceGalonBaru, $parsedTotalSigned, $rowNumber, $warnings);
        if ($incomeRow === null && $parsedTotalSigned === 0 && (isset($map['gender']) || isset($map['address']) || self::cell($row, $map, 'customer_phone') !== '')) {
            return self::parseCustomerRow($row, $map, $rowNumber);
        }

        return $incomeRow;
    }

    /**
     * Mem-parsing baris dari file Master Data Pelanggan (Customer ID, Nama Customer, Jenis Kelamin, Alamat, Nomor Telpon).
     *
     * @param  array<int, string>  $row
     * @param  array<string, int>  $map
     * @return ?array<string, mixed>
     */
    private static function parseCustomerRow(array $row, array $map, int $rowNumber): ?array
    {
        $customerCode = Str::upper(trim(self::cell($row, $map, 'customer_code')));
        if ($customerCode !== '' && preg_match('/^CU\s*-\s*(\d+)$/i', $customerCode, $cm)) {
            $customerCode = 'CU-'.$cm[1];
        }

        $customerName = trim(self::cell($row, $map, 'customer_name'));
        if ($customerCode === '' && preg_match('/^CU\s*-\s*(\d+)$/i', $customerName, $cm)) {
            $customerCode = 'CU-'.$cm[1];
            $customerName = $customerCode;
        } elseif ($customerName === '' && $customerCode !== '') {
            $customerName = $customerCode;
        }

        if ($customerName === '' && $customerCode === '') {
            return null;
        }

        $rawGender = strtolower(trim(self::cell($row, $map, 'gender')));
        $gender = null;
        if ($rawGender !== '') {
            if (self::containsAny($rawGender, ['perempuan', 'wanita', 'female']) || $rawGender === 'p') {
                $gender = 'perempuan';
            } elseif (self::containsAny($rawGender, ['laki', 'pria', 'male']) || $rawGender === 'l') {
                $gender = 'laki_laki';
            }
        }

        $rawAddress = trim(self::cell($row, $map, 'address'));
        $address = (! in_array(strtolower($rawAddress), ['', '-', 'x'], true)) ? $rawAddress : null;

        $rawServiceArea = trim(self::cell($row, $map, 'service_area'));
        $serviceArea = (! in_array(strtolower($rawServiceArea), ['', '-', 'x'], true)) ? $rawServiceArea : null;

        $rawPhone = trim(self::cell($row, $map, 'customer_phone'));
        $normalizedPhone = '';
        if (! in_array(strtolower($rawPhone), ['', '-', 'x'], true)) {
            $digits = preg_replace('/\D+/', '', $rawPhone) ?? '';
            if (strlen($digits) >= 8) {
                $normalizedPhone = substr(Order::normalizePhone($rawPhone), 0, 20);
            }
        }

        return [
            'kind' => 'customer',
            'row_number' => $rowNumber,
            'date' => now(),
            'date_str' => now()->toDateString(),
            'customer_code' => $customerCode,
            'customer_name' => $customerName,
            'customer_or_desc' => $customerCode !== '' && $customerName !== $customerCode ? $customerCode.' · '.$customerName : $customerName,
            'customer_phone' => $normalizedPhone !== '' ? $normalizedPhone : '6280000000000',
            'gender' => $gender,
            'service_area' => $serviceArea,
            'address' => $address,
            'qty_isi_ulang' => 0,
            'qty_galon_baru' => 0,
            'total_qty' => 0,
            'total' => 0,
            'status_label' => 'Data Pelanggan',
            'pay_label' => $gender === 'laki_laki' ? 'Laki-laki' : ($gender === 'perempuan' ? 'Perempuan' : '-'),
        ];
    }

    /**
     * @param  array<int, string>  $row
     * @param  array<string, int>  $map
     * @param  array<int, string>  $warnings
     * @return ?array<string, mixed>
     */
    private static function parseExpenseRow(
        array $row,
        array $map,
        Carbon $orderDate,
        string $rawCategory,
        int $parsedTotalSigned,
        int $rowNumber,
        array &$warnings
    ): ?array {
        $amount = abs($parsedTotalSigned);
        if ($amount <= 0) {
            return null;
        }
        if ($amount > self::MAX_AMOUNT_PER_ROW) {
            $warnings[] = "Baris {$rowNumber}: nominal pengeluaran ({$amount}) melebihi batas wajar sehingga dilewati.";

            return null;
        }

        $payOrMeta = self::cell($row, $map, 'payment_method');
        $notes = self::cell($row, $map, 'notes');
        $descOrCustomer = self::cell($row, $map, 'description_or_customer');
        $customerName = self::cell($row, $map, 'customer_name');
        $product = self::cell($row, $map, 'product');

        // Resolve description
        $description = $notes !== '' ? $notes : ($descOrCustomer !== '' ? $descOrCustomer : ($customerName !== '' ? $customerName : ($product !== '' ? $product : '')));

        // Resolve category
        $categoryCandidate = $rawCategory !== '' ? $rawCategory : ($description !== '' ? $description : $payOrMeta);
        $category = self::mapExpenseCategory($categoryCandidate);

        if ($description === '') {
            $description = Expense::CATEGORIES[$category] ?? 'Pengeluaran (Impor Spreadsheet)';
        }

        $paymentMethod = self::normalizePaymentMethod($payOrMeta);

        return [
            'kind' => 'expense',
            'row_number' => $rowNumber,
            'date' => $orderDate,
            'date_str' => $orderDate->toDateString(),
            'category' => $category,
            'amount' => $amount,
            'description' => $description,
            'customer_or_desc' => $description,
            'payment_method' => $paymentMethod,
            'qty_isi_ulang' => 0,
            'qty_galon_baru' => 0,
            'total_qty' => 0,
            'total' => $amount,
            'status_label' => 'Pengeluaran',
            'pay_label' => Expense::CATEGORIES[$category] ?? 'Lainnya',
        ];
    }

    /**
     * @param  array<int, string>  $row
     * @param  array<string, int>  $map
     * @param  array<int, string>  $warnings
     * @return ?array<string, mixed>
     */
    private static function parseIncomeRow(
        array $row,
        array $map,
        Carbon $orderDate,
        int $priceIsiUlang,
        int $priceGalonBaru,
        int $parsedTotalSigned,
        int $rowNumber,
        array &$warnings
    ): ?array {
        $orderNumber = self::cell($row, $map, 'order_number');
        $invoiceNumber = self::cell($row, $map, 'invoice_number');
        if ($invoiceNumber === '-') {
            $invoiceNumber = '';
        }

        $customerCode = Str::upper(trim(self::cell($row, $map, 'customer_code')));
        if ($customerCode !== '' && preg_match('/^CU\s*-\s*(\d+)$/i', $customerCode, $cm)) {
            $customerCode = 'CU-'.$cm[1];
        }

        $customerName = self::cell($row, $map, 'customer_name');
        $descOrCustomer = self::cell($row, $map, 'description_or_customer');
        $notes = self::cell($row, $map, 'notes');

        if ($customerName === '' && $descOrCustomer !== '') {
            if (preg_match('/^((?:ORD|TY)-[A-Z0-9-]+)\s*-\s*(.+)$/i', $descOrCustomer, $dm)) {
                if ($orderNumber === '') {
                    $orderNumber = trim($dm[1]);
                }
                $customerName = trim($dm[2]);
            } else {
                $customerName = $descOrCustomer;
            }
        }

        if ($customerName === '' && $notes !== '' && self::cell($row, $map, 'entry_type') !== '') {
            $customerName = $notes;
        }

        if ($customerCode === '' && preg_match('/^CU\s*-\s*(\d+)$/i', $customerName, $cm)) {
            $customerCode = 'CU-'.$cm[1];
            $customerName = $customerCode;
        } elseif ($customerName === '' && $customerCode !== '') {
            $customerName = $customerCode;
        }

        $rawPhone = self::cell($row, $map, 'customer_phone');
        $normalizedPhone = $rawPhone !== '' ? Order::normalizePhone($rawPhone) : '6280000000000';
        if (strlen($normalizedPhone) < 8) {
            $normalizedPhone = '6280000000000';
        }
        $normalizedPhone = substr($normalizedPhone, 0, 20);

        $rawProductCode = Str::upper(trim(self::cell($row, $map, 'product_code')));
        if ($rawProductCode !== '' && preg_match('/^TY\s*-\s*(\d+)$/i', $rawProductCode, $pm)) {
            $rawProductCode = 'TY-'.$pm[1];
        }
        $rawProduct = self::cell($row, $map, 'product');
        if ($rawProductCode === '' && preg_match('/\b(TY-\d{2,4})\b/i', $rawProduct, $pm)) {
            $rawProductCode = Str::upper($pm[1]);
        }

        $catalog = self::inventoryCatalog();
        $matchedInventory = $rawProductCode !== '' ? $catalog->get($rawProductCode) : null;
        if (! $matchedInventory && $rawProduct !== '') {
            $matchedInventory = $catalog->first(
                fn (InventoryItem $it): bool => strcasecmp(trim((string) $it->name), trim($rawProduct)) === 0
            );
        }

        $rawQtyIsi = self::cell($row, $map, 'qty_isi_ulang');
        $rawQtyBaru = self::cell($row, $map, 'qty_galon_baru');
        $rawQtyGeneric = self::cell($row, $map, 'quantity');

        [$qtyIsiUlang, $qtyGalonBaru, $isPhoneLeak] = self::resolveQuantities(
            $rawQtyIsi,
            $rawQtyBaru,
            $rawQtyGeneric,
            $rawProduct,
            $notes
        );

        if ($matchedInventory && $rawQtyIsi === '' && $rawQtyBaru === '' && self::isPackageInventoryItem($matchedInventory)) {
            $qtyGalonBaru = max($qtyIsiUlang, $qtyGalonBaru);
            $qtyIsiUlang = 0;
        }

        if ($isPhoneLeak) {
            $warnings[] = "Baris {$rowNumber}: kolom jumlah terdeteksi berisi nomor telepon/angka tidak wajar sehingga dilewati.";

            return null;
        }

        if ($qtyIsiUlang > self::MAX_GALLON_QTY_PER_ROW || $qtyGalonBaru > self::MAX_GALLON_QTY_PER_ROW) {
            $warnings[] = "Baris {$rowNumber}: jumlah galon melebihi batas wajar (maks ".self::MAX_GALLON_QTY_PER_ROW.') sehingga dilewati.';

            return null;
        }

        $totalQty = $qtyIsiUlang + $qtyGalonBaru;
        $explicitTotal = max(0, $parsedTotalSigned);

        $rawUnitPrice = self::cell($row, $map, 'unit_price');
        $rawTotalStr = self::cell($row, $map, 'total');

        // Deteksi transaksi gratis / free (misalnya Eko toya galon gratis, kode barang 'free', harga Rp -, dsb)
        $codeLower = strtolower(trim((string) $rawProductCode));
        $prodLower = strtolower(trim((string) $rawProduct));
        $rawUnitLower = strtolower(trim((string) $rawUnitPrice));
        $rawTotalLower = strtolower(trim((string) $rawTotalStr));
        $notesLower = strtolower(trim((string) $notes));

        $isFree = in_array($codeLower, ['free', 'gratis', 'sample', 'bonus', 'promo'], true)
            || str_contains($codeLower, 'free')
            || str_contains($codeLower, 'gratis')
            || str_contains($prodLower, 'free')
            || str_contains($prodLower, 'gratis')
            || str_contains($notesLower, 'free')
            || str_contains($notesLower, 'gratis')
            || (
                in_array($rawUnitLower, ['-', 'rp -', 'rp. -', 'rp.-', '0', 'rp 0', 'rp. 0', 'free', 'gratis'], true)
                && in_array($rawTotalLower, ['-', 'rp -', 'rp. -', 'rp.-', '0', 'rp 0', 'rp. 0', 'free', 'gratis', ''], true)
            );

        if (($customerName === '' && $customerCode === '') || ($totalQty < 1 && $explicitTotal <= 0 && ! $isFree)) {
            return null;
        }

        $rawShipping = self::cell($row, $map, 'shipping_cost');
        $shippingCost = $rawShipping !== '' ? max(0, abs(self::parseMoneySigned($rawShipping))) : 0;
        if ($shippingCost > self::MAX_SHIPPING_PER_ROW) {
            $shippingCost = 0;
        }

        if ($isFree) {
            $explicitUnitPrice = 0;
            $calculatedSubtotal = 0;
            $total = 0;
            $unitPrice = 0;
            $productType = 'free';
            $resolvedProductCode = ($codeLower !== '' && $codeLower !== '-') ? $codeLower : 'free';
            $resolvedProductName = $rawProduct !== '' ? $rawProduct : 'Air Isi Ulang (Free)';
            if ($notes === '') {
                $notes = 'Free';
            } elseif (! str_contains(strtolower($notes), 'free')) {
                $notes .= ' (Free)';
            }
        } else {
            $explicitUnitPrice = $rawUnitPrice !== '' ? max(0, abs(self::parseMoneySigned($rawUnitPrice))) : 0;
            if ($explicitUnitPrice === 0 && $matchedInventory && (int) $matchedInventory->selling_price > 0) {
                $explicitUnitPrice = (int) $matchedInventory->selling_price;
            }

            $calculatedSubtotal = ($qtyIsiUlang * ($explicitUnitPrice > 0 ? $explicitUnitPrice : $priceIsiUlang))
                + ($qtyGalonBaru * ($explicitUnitPrice > 0 ? $explicitUnitPrice : $priceGalonBaru));

            $total = $explicitTotal > 0 ? $explicitTotal : ($calculatedSubtotal + $shippingCost);
            if ($total > self::MAX_AMOUNT_PER_ROW) {
                $warnings[] = "Baris {$rowNumber}: nominal total melebihi batas wajar sehingga dilewati.";

                return null;
            }

            if ($qtyIsiUlang > 0 && $qtyGalonBaru > 0) {
                $productType = 'campuran';
                $unitPrice = $totalQty > 0 ? (int) round(max(0, $total - $shippingCost) / $totalQty) : $priceIsiUlang;
            } elseif ($qtyGalonBaru > 0) {
                $productType = 'galon_baru';
                $unitPrice = $explicitTotal > 0
                    ? (int) round(max(0, $total - $shippingCost) / $qtyGalonBaru)
                    : ($explicitUnitPrice > 0 ? $explicitUnitPrice : $priceGalonBaru);
            } else {
                $productType = 'isi_ulang';
                $unitPrice = $totalQty > 0
                    ? ($explicitTotal > 0
                        ? (int) round(max(0, $total - $shippingCost) / $totalQty)
                        : ($explicitUnitPrice > 0 ? $explicitUnitPrice : $priceIsiUlang))
                    : $total;
            }

            if (! $matchedInventory && $unitPrice > 0) {
                $matchedInventory = self::matchInventoryByPrice($catalog, $productType, $unitPrice);
            }

            $resolvedProductCode = $matchedInventory?->code ?? ($rawProductCode !== '' ? $rawProductCode : null);
            $resolvedProductName = $matchedInventory?->name ?? ($rawProduct !== '' ? $rawProduct : null);
        }

        $rawPayMethod = self::cell($row, $map, 'payment_method');
        if ($rawPayMethod === '') {
            $rawPayMethod = self::cell($row, $map, 'expense_category');
        }
        $rawPayStatus = self::cell($row, $map, 'payment_status');
        $rawOrderStatus = self::cell($row, $map, 'order_status');
        if ($rawPayStatus === '' && $rawOrderStatus === '' && $rawPayMethod !== '') {
            $rawPayStatus = $rawPayMethod;
        }
        $rawDelivery = self::cell($row, $map, 'delivery_method');
        $rawSource = self::cell($row, $map, 'order_source');

        $courierName = self::cell($row, $map, 'courier_name');
        if ($courierName === '' && isset($map['courier'])) {
            $courierName = self::cell($row, $map, 'courier');
        }

        $payMethod = self::normalizePaymentMethod($rawPayMethod);
        [$orderStatus, $payStatus] = self::normalizeStatuses($rawOrderStatus, $rawPayStatus, $payMethod);
        $orderSource = self::normalizeOrderSource($rawSource);
        $deliveryMethod = self::normalizeDeliveryMethod($rawDelivery, $shippingCost, $orderSource);
        if ($courierName === '' && $deliveryMethod === 'diantar') {
            $courierName = 'Eko';
        }

        if ($isFree) {
            $payStatus = 'lunas';
            $orderStatus = 'selesai';
            $payMethod = in_array($payMethod, ['free', 'gratis'], true) ? $payMethod : ($payMethod ?: 'free');
        }

        $serviceArea = self::cell($row, $map, 'service_area');
        $address = self::cell($row, $map, 'address');
        if ($address === '') {
            $address = $deliveryMethod === 'diantar' ? 'Diimpor dari Spreadsheet' : 'Ambil sendiri di depot';
        }

        return [
            'kind' => 'income',
            'row_number' => $rowNumber,
            'date' => $orderDate,
            'date_str' => $orderDate->toDateString(),
            'order_number' => $orderNumber,
            'invoice_number' => $invoiceNumber,
            'customer_code' => $customerCode,
            'customer_name' => $customerName,
            'customer_or_desc' => $customerCode !== '' && $customerName !== $customerCode ? $customerCode.' · '.$customerName : $customerName,
            'customer_phone' => $normalizedPhone,
            'service_area' => $serviceArea !== '' ? $serviceArea : null,
            'address' => $address,
            'courier_name' => $courierName !== '' ? $courierName : null,
            'notes' => $notes,
            'product_type' => $productType,
            'product_code' => $resolvedProductCode,
            'product_name' => $resolvedProductName,
            'qty_isi_ulang' => $qtyIsiUlang,
            'qty_galon_baru' => $qtyGalonBaru,
            'total_qty' => $totalQty,
            'unit_price' => max(0, $unitPrice),
            'shipping_cost' => $shippingCost,
            'total' => $total,
            'delivery_method' => $deliveryMethod,
            'payment_method' => $payMethod,
            'order_status' => $orderStatus,
            'payment_status' => $payStatus,
            'order_source' => $orderSource,
            'status_label' => $isFree ? 'Free (Gratis)' : ucfirst(str_replace('_', ' ', $payStatus)),
            'pay_label' => $isFree ? 'FREE' : strtoupper($payMethod),
            'is_free' => $isFree,
        ];
    }

    /**
     * Menentukan jumlah Isi Ulang dan Beli Kemasan dari berbagai bentuk kolom spreadsheet.
     *
     * @return array{0: int, 1: int, 2: bool}
     */
    private static function resolveQuantities(
        string $rawQtyIsi,
        string $rawQtyBaru,
        string $rawQtyGeneric,
        string $rawProduct,
        string $notes
    ): array {
        if (self::looksLikePhoneNumber($rawQtyIsi) || self::looksLikePhoneNumber($rawQtyBaru) || self::looksLikePhoneNumber($rawQtyGeneric)) {
            return [0, 0, true];
        }

        $qtyIsi = $rawQtyIsi !== '' ? self::parsePositiveInt($rawQtyIsi) : 0;
        $qtyBaru = $rawQtyBaru !== '' ? self::parsePositiveInt($rawQtyBaru) : 0;
        if ($qtyIsi > 0 || $qtyBaru > 0) {
            return [$qtyIsi, $qtyBaru, false];
        }

        $genericQty = $rawQtyGeneric !== '' ? self::parsePositiveInt($rawQtyGeneric) : 0;
        $prodLower = strtolower($rawProduct !== '' ? $rawProduct : $notes);

        if ($genericQty > 0) {
            $isKemasanOnly = self::containsAny($prodLower, ['kemasan', 'galon baru', 'beli galon'])
                && ! self::containsAny($prodLower, ['isi ulang', 'refill']);

            return $isKemasanOnly ? [0, $genericQty, false] : [$genericQty, 0, false];
        }

        // Tangani format gabungan dalam satu sel seperti "Isi Ulang x 2, Beli Kemasan x 1"
        if ($rawProduct !== '') {
            if (preg_match('/isi\s*ulang[^0-9]{0,8}(\d+)/i', $rawProduct, $mIsi)) {
                $qtyIsi = (int) $mIsi[1];
            }
            if (preg_match('/(?:beli\s*kemasan|galon\s*baru|kemasan)[^0-9]{0,8}(\d+)/i', $rawProduct, $mBaru)) {
                $qtyBaru = (int) $mBaru[1];
            }
            if ($qtyIsi === 0 && $qtyBaru === 0 && preg_match('/(?:x|×)\s*(\d+)/i', $rawProduct, $mAny)) {
                $count = (int) $mAny[1];
                if (self::containsAny($prodLower, ['kemasan', 'galon baru'])) {
                    $qtyBaru = $count;
                } else {
                    $qtyIsi = $count;
                }
            }
        }

        return [$qtyIsi, $qtyBaru, false];
    }

    /**
     * Mem-parsing nominal rupiah dengan aman (menangani "Rp 18.000", "18.000,00", "18000.00", "-30000").
     */
    private static function parseMoneySigned(string $raw): int
    {
        $trimmed = trim($raw);
        if ($trimmed === '' || $trimmed === '-') {
            return 0;
        }

        $isNegative = str_starts_with($trimmed, '-') || (str_starts_with($trimmed, '(') && str_ends_with($trimmed, ')'));
        $clean = preg_replace('/[^0-9.,]/', '', $trimmed) ?? '';
        if ($clean === '') {
            return 0;
        }

        // Jika berakhir dengan koma/titik desimal 1-2 digit (mis. 18000.00 atau 18.000,00), buang bagian desimalnya
        if (preg_match('/^(.+)[.,](\d{1,2})$/', $clean, $decMatch)) {
            $clean = $decMatch[1];
        }

        $digits = preg_replace('/\D+/', '', $clean) ?? '';
        if ($digits === '') {
            return 0;
        }

        $value = (int) $digits;

        return $isNegative ? -$value : $value;
    }

    private static function parsePositiveInt(string $raw): int
    {
        $clean = trim($raw);
        if ($clean === '') {
            return 0;
        }
        if (preg_match('/^(\d+)[.,]0+$/', $clean, $m)) {
            return (int) $m[1];
        }

        $digits = preg_replace('/\D+/', '', $clean) ?? '';

        return $digits !== '' ? max(0, (int) $digits) : 0;
    }

    private static function parseDate(string $rawDate): Carbon
    {
        $trimmed = trim($rawDate);
        if ($trimmed === '' || $trimmed === '-') {
            return now();
        }

        // Serial tanggal numerik Excel (1982 s/d 2091)
        if (is_numeric($trimmed)) {
            $serial = (float) $trimmed;
            if ($serial >= 30000 && $serial <= 70000) {
                return Carbon::create(1899, 12, 30, 10, 0, 0)->addDays((int) floor($serial));
            }
        }

        $translated = str_ireplace(
            ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'Agu', 'Ags', 'September', 'Oktober', 'Okt', 'November', 'Desember', 'Des'],
            ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Aug', 'Aug', 'Sep', 'Oct', 'Oct', 'Nov', 'Dec', 'Dec'],
            $trimmed
        );
        $normalized = str_replace('/', '-', $translated);
        $hasTime = (bool) preg_match('/\d{1,2}:\d{2}/', $normalized);

        try {
            $dt = Carbon::parse($normalized);

            return $hasTime ? $dt : $dt->setTime(10, 0, 0);
        } catch (\Throwable) {
            return now();
        }
    }

    private static function normalizePaymentMethod(string $raw): string
    {
        $val = strtolower(trim($raw));
        if ($val === '') {
            return 'tunai';
        }
        if (str_contains($val, 'qris')) {
            return 'qris';
        }
        if (self::containsAny($val, ['transfer', 'bca', 'bri', 'bni', 'mandiri', 'bank'])) {
            return 'transfer';
        }
        if (self::containsAny($val, ['piutang', 'nanti', 'hutang', 'utang', 'tempo'])) {
            return 'piutang';
        }
        if (str_contains($val, 'cod')) {
            return 'cod';
        }
        if (self::containsAny($val, ['tunai', 'cash'])) {
            return 'tunai';
        }

        return 'tunai';
    }

    /**
     * @return array{0: string, 1: string}
     */
    private static function normalizeStatuses(string $rawOrderStatus, string $rawPayStatus, string $payMethod): array
    {
        $ordLower = strtolower(trim($rawOrderStatus));
        $payLower = strtolower(trim($rawPayStatus));

        // Evaluasi status pembayaran terlebih dahulu
        $payStatus = 'lunas';
        $paySourceText = $payLower !== '' ? $payLower : $ordLower;
        if (self::containsAny($paySourceText, ['batal', 'cancel'])) {
            $payStatus = 'dibatalkan';
        } elseif (self::containsAny($paySourceText, ['sebagian', 'dp', 'cicil'])) {
            $payStatus = 'sebagian';
        } elseif (self::containsAny($paySourceText, ['belum', 'unpaid', 'pending', 'piutang', 'utang'])) {
            $payStatus = 'belum_dibayar';
        } elseif ($payLower === '' && $payMethod === 'piutang' && ! self::containsAny($ordLower, ['lunas', 'paid'])) {
            $payStatus = 'belum_dibayar';
        }

        // Evaluasi status pesanan
        $orderStatus = $payStatus === 'dibatalkan' ? 'dibatalkan' : 'selesai';
        if ($ordLower !== '') {
            if (self::containsAny($ordLower, ['batal', 'cancel'])) {
                $orderStatus = 'dibatalkan';
                $payStatus = 'dibatalkan';
            } elseif (self::containsAny($ordLower, ['menunggu', 'baru', 'pending'])) {
                $orderStatus = 'menunggu_konfirmasi';
            } elseif (self::containsAny($ordLower, ['diproses', 'proses'])) {
                $orderStatus = 'diproses';
            } elseif (self::containsAny($ordLower, ['dikirim', 'diantar', 'pengiriman'])) {
                $orderStatus = 'dikirim';
            } elseif (self::containsAny($ordLower, ['dikonfirmasi', 'konfirmasi'])) {
                $orderStatus = 'dikonfirmasi';
            } elseif (self::containsAny($ordLower, ['selesai', 'lunas', 'paid', 'done'])) {
                $orderStatus = 'selesai';
            }
        }
        // Riwayat transaksi yang diimpor dari spreadsheet secara default status fisiknya adalah 'selesai'
        // (galon sudah sampai ke pelanggan di masa lalu), meskipun status pembayarannya masih piutang.

        return [$orderStatus, $payStatus];
    }

    private static function normalizeOrderSource(string $raw): string
    {
        $val = strtolower(trim($raw));
        if (self::containsAny($val, ['website', 'web', 'online', 'toya'])) {
            return 'website';
        }
        if (self::containsAny($val, ['whatsapp', 'wa'])) {
            return 'whatsapp';
        }

        return 'langsung';
    }

    private static function normalizeDeliveryMethod(string $raw, int $shippingCost, string $orderSource): string
    {
        $val = strtolower(trim($raw));
        if (self::containsAny($val, ['ambil', 'depot', 'pickup', 'sendiri'])) {
            return 'ambil_sendiri';
        }
        if (self::containsAny($val, ['antar', 'diantar', 'kirim', 'kurir', 'delivery'])) {
            return 'diantar';
        }

        // Data pesanan yang diimpor dari spreadsheet secara default adalah pesanan antar (diantar)
        return 'diantar';
    }

    public static function isKnownExpenseCategory(string $raw): bool
    {
        $val = strtolower(trim($raw));
        if ($val === '') {
            return false;
        }
        if (array_key_exists($val, Expense::CATEGORIES)) {
            return true;
        }

        return self::containsAny($val, [
            'isi ulang tangki', 'tangki', 'stok air', 'mata air', 'air tangki',
            'upah dan antar', 'bensin', 'bbm', 'solar', 'ongkos', 'kurir', 'antar',
            'bahan dan kemasan', 'bahan baku', 'tutup galon', 'tisu', 'segel', 'tutup',
            'perawatan alat', 'perawatan', 'mesin', 'filter', 'servis', 'service', 'dinamo', 'pompa', 'membran', 'ro',
            'listrik', 'pln', 'pulsa', 'kuota', 'operasional', 'kebersihan', 'gaji', 'upah', 'atk', 'konsumsi', 'makan',
            'bon', 'kasbon', 'pinjaman', 'marketing', 'promosi', 'iklan',
        ]);
    }

    private static function mapExpenseCategory(string $raw): string
    {
        $val = strtolower(trim($raw));
        if (array_key_exists($val, Expense::CATEGORIES)) {
            return $val;
        }
        if (self::containsAny($val, ['gaji', 'upah', 'honor', 'bonus'])) {
            return 'gaji';
        }
        if (self::containsAny($val, ['bon', 'kasbon', 'pinjaman', 'hutang'])) {
            return 'kasbon';
        }
        if (self::containsAny($val, ['marketing', 'promosi', 'iklan', 'brosur', 'banner'])) {
            return 'marketing';
        }
        if (self::containsAny($val, ['tangki', 'tanki', 'stok air', 'isi ulang tangki', 'air isi ulang', 'mata air'])) {
            return 'stok_air';
        }
        if (self::containsAny($val, ['bensin', 'bbm', 'solar', 'pertalite', 'pertamax'])) {
            return 'bensin';
        }
        if (self::containsAny($val, ['jersey', 'kaos', 'seragam', 'baju'])) {
            return 'seragam';
        }
        if (self::containsAny($val, ['troli', 'trolley', 'galon rak', 'peralatan'])) {
            return 'peralatan';
        }
        if (self::containsAny($val, ['fee', 'komisi', 'fee agen', 'agen'])) {
            return 'fee_agen';
        }
        if (self::containsAny($val, ['motor', 'ban', 'oli', 'tambal', 'pompa ban', 'bengkel', 'servis', 'service', 'perbaikan'])) {
            return 'servis_kendaraan';
        }
        if (self::containsAny($val, ['tutup', 'tisu', 'segel', 'kemasan', 'bahan', 'plastik', 'sabun'])) {
            return 'bahan_dan_kemasan';
        }
        if (self::containsAny($val, ['perawatan alat', 'mesin', 'filter', 'toren', 'dinamo', 'pompa air'])) {
            return 'perawatan_alat';
        }
        if (self::containsAny($val, ['makan', 'konsumsi', 'snack', 'minum'])) {
            return 'konsumsi';
        }
        if (self::containsAny($val, ['air bening'])) {
            return 'stok_air';
        }
        if (self::containsAny($val, ['buku', 'atk', 'kertas', 'pulpen', 'nota'])) {
            return 'atk';
        }
        if (self::containsAny($val, ['listrik', 'pln', 'pulsa', 'kuota'])) {
            return 'listrik';
        }

        return 'lainnya';
    }

    /**
     * @param  array<string, int>  $map
     */
    private static function cell(array $row, array $map, string $field): string
    {
        if (! isset($map[$field])) {
            return '';
        }

        return trim((string) ($row[$map[$field]] ?? ''));
    }

    /**
     * @param  array<int, array<int, string>>  $rows
     * @return array<int, string>
     */
    private static function columnSamples(array $rows, int $colIdx): array
    {
        $samples = [];
        foreach ($rows as $row) {
            $val = trim((string) ($row[$colIdx] ?? ''));
            if ($val !== '' && $val !== '-') {
                $samples[] = $val;
            }
        }

        return $samples;
    }

    /**
     * @param  array<int, string>  $samples
     */
    private static function samplesLookNumeric(array $samples): bool
    {
        if (empty($samples)) {
            return false;
        }
        $numericCount = 0;
        foreach ($samples as $s) {
            if (preg_match('/^[\d.,\s-]+$/', $s)) {
                $numericCount++;
            }
        }

        return $numericCount >= ceil(count($samples) * 0.6);
    }

    /**
     * @param  array<int, string>  $samples
     */
    private static function samplesContainPhoneNumbers(array $samples): bool
    {
        foreach ($samples as $s) {
            if (self::looksLikePhoneNumber($s)) {
                return true;
            }
        }

        return false;
    }

    private static function looksLikePhoneNumber(string $raw): bool
    {
        $compact = preg_replace('/[\s.\-()+]+/', '', trim($raw)) ?? '';
        if ($compact === '' || ! ctype_digit($compact)) {
            return false;
        }

        return (bool) preg_match('/^(?:08|628|8)\d{7,12}$/', $compact);
    }

    /**
     * @param  array<int, string>  $samples
     */
    private static function samplesLookLikeDates(array $samples): bool
    {
        $matches = 0;
        foreach ($samples as $s) {
            if (preg_match('/^\d{4}[-\/]\d{2}[-\/]\d{2}/', $s) || preg_match('/^\d{1,2}[-\/]\d{1,2}[-\/]\d{2,4}/', $s)) {
                $matches++;
            }
        }

        return $matches > 0 && $matches >= ceil(count($samples) * 0.5);
    }

    /**
     * @param  array<int, string>  $samples
     */
    private static function samplesMatchRegex(array $samples, string $pattern): bool
    {
        $matches = 0;
        foreach ($samples as $s) {
            if (preg_match($pattern, $s)) {
                $matches++;
            }
        }

        return $matches > 0 && $matches >= ceil(count($samples) * 0.5);
    }

    /**
     * @param  array<int, string>  $samples
     * @param  array<int, string>  $keywords
     */
    private static function samplesContainAny(array $samples, array $keywords): bool
    {
        foreach ($samples as $s) {
            if (self::containsAny(strtolower($s), $keywords)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, string>  $samples
     */
    private static function samplesAreSmallIntegers(array $samples): bool
    {
        if (empty($samples)) {
            return false;
        }
        foreach ($samples as $s) {
            if (! preg_match('/^\d{1,4}$/', $s) || (int) $s > 500) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<int, string>  $samples
     */
    private static function samplesAreCurrencyIntegers(array $samples): bool
    {
        if (empty($samples)) {
            return false;
        }
        $valid = 0;
        foreach ($samples as $s) {
            if (self::looksLikePhoneNumber($s)) {
                return false;
            }
            $num = abs(self::parseMoneySigned($s));
            if ($num >= 500 && $num <= self::MAX_AMOUNT_PER_ROW) {
                $valid++;
            }
        }

        return $valid >= ceil(count($samples) * 0.6);
    }

    /**
     * @param  array<string, int>  $map
     */
    private static function describeFormat(array $map, int $incomeCount, int $expenseCount, int $customerCount = 0): string
    {
        if ($customerCount > 0 && $incomeCount === 0 && $expenseCount === 0) {
            return 'Daftar Data Pelanggan TOYA+';
        }
        if ($incomeCount > 0 && $expenseCount > 0) {
            return 'Laporan Arus Kas (Pemasukan & Pengeluaran)';
        }
        if ($expenseCount > 0 && $incomeCount === 0) {
            return 'Catatan Pengeluaran Operasional';
        }
        if (isset($map['order_number']) && isset($map['product'])) {
            return 'Spreadsheet Daftar Pesanan';
        }

        return 'Spreadsheet Penjualan TOYA+';
    }

    /**
     * Memuat katalog Data Barang (inventory_items) keyed by uppercase kode barang.
     *
     * @return Collection<string, InventoryItem>
     */
    private static function inventoryCatalog(): Collection
    {
        try {
            if (Schema::hasTable('inventory_items')) {
                $rows = InventoryItem::query()->orderBy('sort_order')->orderBy('id')->get();
                if ($rows->isNotEmpty()) {
                    return $rows->keyBy(fn (InventoryItem $it): string => Str::upper((string) $it->code));
                }
            }
        } catch (\Throwable) {
        }

        return collect(InventoryItem::defaultItems())
            ->map(fn (array $row): InventoryItem => new InventoryItem($row))
            ->keyBy(fn (InventoryItem $it): string => Str::upper((string) $it->code));
    }

    private static function isPackageInventoryItem(InventoryItem $item): bool
    {
        $code = Str::upper((string) $item->code);
        $name = (string) $item->name;

        return str_starts_with($code, 'TY-2')
            || stripos($name, 'Galon +') !== false
            || stripos($name, 'Kran') !== false;
    }

    /**
     * @param  Collection<string, InventoryItem>  $catalog
     */
    private static function matchInventoryByPrice(Collection $catalog, string $productType, int $unitPrice): ?InventoryItem
    {
        if ($unitPrice <= 0) {
            return null;
        }

        $isPackageTarget = $productType === 'galon_baru';
        $pool = $catalog->filter(fn (InventoryItem $it): bool => self::isPackageInventoryItem($it) === $isPackageTarget);

        return $pool->first(fn (InventoryItem $it): bool => (int) $it->selling_price === $unitPrice);
    }

    /**
     * @param  array<string, int>  $map
     */
    private static function describeMappedColumns(array $map): string
    {
        $labels = [
            'date' => 'Tanggal',
            'order_number' => 'No. Pesanan',
            'customer_code' => 'ID Pelanggan',
            'customer_name' => 'Pelanggan',
            'gender' => 'Jenis Kelamin',
            'address' => 'Alamat',
            'description_or_customer' => 'Keterangan/Pelanggan',
            'customer_phone' => 'No. HP/WA',
            'product_code' => 'Kode Barang',
            'product' => 'Produk',
            'qty_isi_ulang' => 'Isi Ulang',
            'qty_galon_baru' => 'Beli Kemasan',
            'quantity' => 'Jumlah',
            'shipping_cost' => 'Ongkir',
            'expense_amount' => 'Pengeluaran',
            'income_amount' => 'Pemasukan',
            'total' => 'Total/Nominal',
            'payment_method' => 'Metode Bayar',
            'order_status' => 'Status',
            'entry_type' => 'Jenis',
            'expense_category' => 'Kategori Biaya',
        ];
        $found = [];
        foreach ($labels as $key => $label) {
            if (isset($map[$key])) {
                $found[] = $label;
            }
        }

        return implode(', ', $found);
    }

    private static function normalizeHeader(string $raw): string
    {
        $clean = self::stripBom($raw);

        return trim((string) preg_replace('/[^a-z0-9]+/', ' ', strtolower($clean)));
    }

    private static function stripBom(string $text): string
    {
        return preg_replace('/^\xEF\xBB\xBF/', '', $text) ?? $text;
    }

    private static function cleanCellText(string $text): string
    {
        $stripped = self::stripBom($text);

        return trim($stripped);
    }

    private static function isBlankRow(array $row): bool
    {
        foreach ($row as $cell) {
            if (trim((string) $cell) !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<int, string>  $needles
     */
    private static function containsAny(string $haystack, array $needles): bool
    {
        foreach ($needles as $needle) {
            if (str_contains($haystack, $needle)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, string>  $warnings
     * @return array<string, mixed>
     */
    private static function emptyResult(array $warnings = []): array
    {
        return [
            'format_label' => 'Tidak dikenal',
            'columns_summary' => '',
            'rows' => [],
            'skipped_rows' => 0,
            'income_count' => 0,
            'expense_count' => 0,
            'customer_count' => 0,
            'estimated_income' => 0,
            'estimated_expense' => 0,
            'total_gallons' => 0,
            'primary_year' => (int) now()->year,
            'date_min' => null,
            'date_max' => null,
            'warnings' => $warnings,
        ];
    }
}
