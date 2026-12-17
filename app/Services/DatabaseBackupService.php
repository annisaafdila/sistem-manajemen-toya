<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Income;
use App\Models\Order;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use ZipArchive;

class DatabaseBackupService
{
    /**
     * Folder penyimpanan berkas cadangan database.
     */
    public static function getBackupDir(): string
    {
        $dir = storage_path('app/backups');
        if (! File::isDirectory($dir)) {
            File::makeDirectory($dir, 0755, true, true);
        }

        return $dir;
    }

    /**
     * Menghasilkan teks SQL dump lengkap dari seluruh tabel database saat ini.
     */
    public function generateSqlDump(): string
    {
        $connection = DB::connection();
        $driver = $connection->getDriverName(); // mysql, sqlite, pgsql
        $databaseName = $connection->getDatabaseName();
        $now = now()->format('Y-m-d H:i:s');

        $sql = "-- =====================================================\n";
        $sql .= "-- TOYA+ DATABASE BACKUP\n";
        $sql .= "-- Tanggal Cadangan : {$now} WIB\n";
        $sql .= "-- Driver Database  : {$driver}\n";
        $sql .= "-- Nama Database    : {$databaseName}\n";
        $sql .= "-- =====================================================\n\n";

        if ($driver === 'sqlite') {
            $sql .= "PRAGMA foreign_keys = OFF;\n\n";
        } elseif ($driver === 'mysql') {
            $sql .= "SET FOREIGN_KEY_CHECKS=0;\n";
            $sql .= "SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';\n\n";
        }

        $tables = Schema::getTableListing();

        foreach ($tables as $table) {
            // Hindari dump tabel internal sqlite_sequence
            if ($table === 'sqlite_sequence') {
                continue;
            }

            $sql .= "-- -----------------------------------------------------\n";
            $sql .= "-- Struktur Tabel `{$table}`\n";
            $sql .= "-- -----------------------------------------------------\n";

            if ($driver === 'sqlite') {
                $createRow = DB::selectOne("SELECT sql FROM sqlite_master WHERE type='table' AND name = ?", [$table]);
                $sql .= "DROP TABLE IF EXISTS `{$table}`;\n";
                if ($createRow && ! empty($createRow->sql)) {
                    $sql .= $createRow->sql.";\n\n";
                }
            } elseif ($driver === 'mysql') {
                $sql .= "DROP TABLE IF EXISTS `{$table}`;\n";
                $createRow = DB::selectOne("SHOW CREATE TABLE `{$table}`");
                if ($createRow) {
                    $createArray = (array) $createRow;
                    $createSql = $createArray['Create Table'] ?? reset($createArray);
                    $sql .= $createSql.";\n\n";
                }
            } else {
                $sql .= "DROP TABLE IF EXISTS `{$table}`;\n";
            }

            // Dump data baris per baris
            $rows = DB::table($table)->get();
            if ($rows->isNotEmpty()) {
                $sql .= "-- Data untuk Tabel `{$table}` ({$rows->count()} baris)\n";

                foreach ($rows->chunk(100) as $chunk) {
                    foreach ($chunk as $row) {
                        $rowArray = (array) $row;
                        $columns = array_keys($rowArray);
                        $escapedColumns = array_map(fn ($c) => "`{$c}`", $columns);

                        $values = [];
                        foreach ($rowArray as $val) {
                            if (is_null($val)) {
                                $values[] = 'NULL';
                            } elseif (is_numeric($val) && ! is_string($val)) {
                                $values[] = $val;
                            } else {
                                // Escape string aman
                                $escaped = str_replace(
                                    ['\\', "'", "\0", "\n", "\r", '"'],
                                    ['\\\\', "''", '\\0', '\\n', '\\r', '\\"'],
                                    (string) $val
                                );
                                $values[] = "'{$escaped}'";
                            }
                        }

                        $sql .= 'INSERT INTO `'.$table.'` ('.implode(', ', $escapedColumns).') VALUES ('.implode(', ', $values).");\n";
                    }
                }
                $sql .= "\n";
            }
        }

        if ($driver === 'sqlite') {
            $sql .= "PRAGMA foreign_keys = ON;\n";
        } elseif ($driver === 'mysql') {
            $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";
        }

        return $sql;
    }

    /**
     * Membuat berkas cadangan database ke folder storage/app/backups.
     */
    public function createBackupFile(string $type = 'manual'): array
    {
        $backupDir = self::getBackupDir();
        $filename = 'backup-toya-'.now()->format('Y-m-d_His').'.sql';
        $fullPath = $backupDir.DIRECTORY_SEPARATOR.$filename;

        $content = $this->generateSqlDump();
        File::put($fullPath, $content);

        $sizeBytes = File::size($fullPath);
        $sizeFormatted = $this->formatFileSize($sizeBytes);

        $user = Auth::user();
        $adminName = $user?->name ?? ($type === 'otomatis' ? 'Sistem Otomatis (Cron)' : 'Admin');

        ActivityLog::record(
            'cadangan',
            'Cadangan Database',
            "Membuat berkas cadangan [{$filename}] ({$sizeFormatted}, tipe: {$type}) oleh {$adminName}."
        );

        return [
            'filename' => $filename,
            'path' => $fullPath,
            'size' => $sizeBytes,
            'size_formatted' => $sizeFormatted,
            'type' => $type,
            'created_at' => now(),
        ];
    }

    /**
     * Membersihkan berkas cadangan yang sudah lebih tua dari jumlah hari tertentu (default: 30 hari).
     */
    public function cleanOldBackups(int $retentionDays = 30): int
    {
        $backupDir = self::getBackupDir();
        $files = File::glob($backupDir.DIRECTORY_SEPARATOR.'backup-toya-*.sql');
        $deletedCount = 0;
        $threshold = now()->subDays($retentionDays)->timestamp;

        foreach ($files as $file) {
            $lastModified = File::lastModified($file);
            if ($lastModified < $threshold) {
                File::delete($file);
                $deletedCount++;
            }
        }

        if ($deletedCount > 0) {
            ActivityLog::record(
                'cadangan',
                'Pembersihan Cadangan Lama',
                "Menghapus {$deletedCount} berkas cadangan database yang lebih lama dari {$retentionDays} hari."
            );
        }

        return $deletedCount;
    }

    /**
     * Mendapatkan daftar seluruh berkas cadangan yang tersimpan di server.
     */
    public function listBackups(): array
    {
        $backupDir = self::getBackupDir();
        $files = File::glob($backupDir.DIRECTORY_SEPARATOR.'backup-toya-*.sql');
        $list = [];

        foreach ($files as $file) {
            $filename = basename($file);
            $size = File::size($file);
            $modified = Carbon::createFromTimestamp(File::lastModified($file));

            $list[] = [
                'filename' => $filename,
                'path' => $file,
                'size' => $size,
                'size_formatted' => $this->formatFileSize($size),
                'created_at' => $modified,
            ];
        }

        // Urutkan dari yang paling baru
        usort($list, fn ($a, $b) => $b['created_at']->timestamp <=> $a['created_at']->timestamp);

        return $list;
    }

    /**
     * Memulihkan (restore) database dari string SQL atau berkas yang diunggah.
     */
    public function restoreFromSql(string $sqlContent): bool
    {
        if (empty(trim($sqlContent))) {
            return false;
        }

        $connection = DB::connection();
        $driver = $connection->getDriverName();

        // Jalankan multi query
        $connection->unprepared($sqlContent);

        $user = Auth::user();
        $adminName = $user?->name ?? 'Admin';

        ActivityLog::record(
            'cadangan',
            'Pemulihan Database (Restore)',
            "Memulihkan seluruh database dari berkas cadangan SQL oleh {$adminName}."
        );

        return true;
    }

    /**
     * Menghasilkan teks CSV data seluruh transaksi pesanan (kompatibel penuh dengan Excel).
     */
    public function generateOrdersCsv(): string
    {
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, "\xEF\xBB\xBF"); // UTF-8 BOM

        fputcsv($handle, [
            'No',
            'Nomor Pesanan',
            'Nomor Nota',
            'Tanggal Pesanan',
            'Nama Pelanggan',
            'No. WhatsApp',
            'Alamat',
            'Area Layanan',
            'Patokan',
            'Tipe Produk',
            'Qty Isi Ulang',
            'Qty Galon Baru',
            'Total Galon',
            'Metode Kirim',
            'Kurir',
            'Kasir',
            'Metode Bayar',
            'Status Bayar',
            'Status Pesanan',
            'Ongkir (Rp)',
            'Total Tagihan (Rp)',
            'Catatan',
            'Tanggal Selesai',
        ]);

        $orders = Order::orderBy('id', 'asc')->get();
        $index = 1;

        foreach ($orders as $order) {
            fputcsv($handle, [
                $index++,
                $order->order_number,
                $order->invoice_number ?: '-',
                $order->created_at ? $order->created_at->format('Y-m-d H:i') : '-',
                $order->customer_name,
                $order->customer_phone,
                $order->address ?: '-',
                $order->service_area ?: '-',
                $order->landmark ?: '-',
                $order->product_type ?: 'isi_ulang',
                (int) $order->qty_isi_ulang,
                (int) $order->qty_galon_baru,
                (int) $order->quantity,
                $order->delivery_method === 'diantar' ? 'Diantar' : 'Ambil Sendiri',
                $order->courier_name ?: '-',
                $order->cashier_name ?: '-',
                strtoupper((string) $order->payment_method),
                $order->payment_status === 'lunas' ? 'Lunas' : 'Belum Lunas (Piutang)',
                Order::STATUSES[$order->status] ?? $order->status,
                (int) $order->shipping_cost,
                (int) $order->total,
                $order->notes ?: '-',
                $order->completed_at ? $order->completed_at->format('Y-m-d H:i') : '-',
            ]);
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }

    /**
     * Menghasilkan teks CSV data seluruh master pelanggan (kompatibel penuh dengan Excel).
     */
    public function generateCustomersCsv(): string
    {
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, "\xEF\xBB\xBF"); // UTF-8 BOM

        fputcsv($handle, [
            'No',
            'ID Pelanggan',
            'Nama Lengkap',
            'No. WhatsApp',
            'Jenis Kelamin',
            'Alamat',
            'Area Layanan',
            'Patokan',
            'Catatan Khusus',
            'Total Pesanan',
            'Total Akumulasi Belanja (Rp)',
            'Status',
            'Tanggal Mendaftar',
        ]);

        $customers = Customer::orderBy('id', 'asc')->get();
        $index = 1;

        foreach ($customers as $c) {
            fputcsv($handle, [
                $index++,
                $c->customer_code ?: 'CU-'.$c->id,
                $c->name,
                $c->phone,
                $c->genderLabel() ?: ($c->gender === 'laki_laki' ? 'Laki-laki' : ($c->gender === 'perempuan' ? 'Perempuan' : '-')),
                $c->address ?: '-',
                $c->service_area ?: '-',
                $c->landmark ?: '-',
                $c->special_notes ?: '-',
                (int) $c->total_orders,
                (int) $c->total_spent,
                $c->is_blocked ? 'Diblokir' : 'Aktif',
                $c->created_at ? $c->created_at->format('Y-m-d H:i') : '-',
            ]);
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }

    /**
     * Menghasilkan teks CSV ringkasan seluruh data keuangan, pemasukan & pengeluaran depot.
     */
    public function generateFinanceCsv(): string
    {
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, "\xEF\xBB\xBF"); // UTF-8 BOM

        fputcsv($handle, [
            'No',
            'Tanggal',
            'Tipe',
            'Kategori',
            'Uraian / Keterangan',
            'Uang Masuk (Rp)',
            'Uang Keluar (Rp)',
            'Metode Pembayaran',
            'Pencatat / Petugas',
            'No. Referensi',
        ]);

        $rows = [];

        // 1. Pemasukan dari Pesanan Selesai / Terbayar
        $orders = Order::where('status', 'selesai')->orderBy('completed_at', 'asc')->get();
        foreach ($orders as $o) {
            $date = $o->completed_at ? $o->completed_at->format('Y-m-d') : ($o->created_at ? $o->created_at->format('Y-m-d') : '-');
            $rows[] = [
                'date' => $date,
                'type' => 'Pemasukan',
                'category' => 'Penjualan Air & Galon',
                'desc' => "Pesanan {$o->order_number} ({$o->customer_name}) - {$o->quantity} galon",
                'in' => (int) $o->total,
                'out' => 0,
                'method' => strtoupper((string) $o->payment_method),
                'by' => $o->cashier_name ?: ($o->courier_name ?: 'Sistem'),
                'ref' => $o->invoice_number ?: $o->order_number,
            ];
        }

        // 2. Pemasukan Lain-lain
        if (Schema::hasTable('incomes')) {
            $incomes = Income::orderBy('income_date', 'asc')->get();
            foreach ($incomes as $inc) {
                $rows[] = [
                    'date' => $inc->income_date ? $inc->income_date->format('Y-m-d') : '-',
                    'type' => 'Pemasukan',
                    'category' => Income::PRIMARY_CATEGORIES[$inc->category] ?? ($inc->category ?: 'Pemasukan Lain'),
                    'desc' => $inc->description ?: 'Pemasukan Non-Penjualan',
                    'in' => (int) $inc->amount,
                    'out' => 0,
                    'method' => strtoupper((string) $inc->payment_method),
                    'by' => $inc->created_by ?: 'Admin',
                    'ref' => 'INC-'.$inc->id,
                ];
            }
        }

        // 3. Pengeluaran Operasional
        if (Schema::hasTable('expenses')) {
            $expenses = Expense::orderBy('expense_date', 'asc')->get();
            foreach ($expenses as $exp) {
                $rows[] = [
                    'date' => $exp->expense_date ? $exp->expense_date->format('Y-m-d') : '-',
                    'type' => 'Pengeluaran',
                    'category' => Expense::PRIMARY_CATEGORIES[$exp->category] ?? ($exp->category ?: 'Pengeluaran Operasional'),
                    'desc' => $exp->description ?: 'Pengeluaran',
                    'in' => 0,
                    'out' => (int) $exp->amount,
                    'method' => strtoupper((string) $exp->payment_method),
                    'by' => $exp->created_by ?: 'Admin',
                    'ref' => 'EXP-'.$exp->id,
                ];
            }
        }

        // Urutkan berdasarkan tanggal ascending
        usort($rows, fn ($a, $b) => strcmp((string) $a['date'], (string) $b['date']));

        $index = 1;
        foreach ($rows as $r) {
            fputcsv($handle, [
                $index++,
                $r['date'],
                $r['type'],
                $r['category'],
                $r['desc'],
                $r['in'],
                $r['out'],
                $r['method'],
                $r['by'],
                $r['ref'],
            ]);
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }

    /**
     * Membuat berkas arsip ZIP paket cadangan lengkap (SQL + Excel CSV Transaksi, Pelanggan & Keuangan)
     * yang siap diunduh dan disimpan langsung di flashdisk atau laptop owner.
     */
    public function createFullZipBackup(): array
    {
        $backupDir = self::getBackupDir();
        $dateStr = now()->format('Y-m-d_His');
        $zipFilename = 'backup-paket-lengkap-toya-'.$dateStr.'.zip';
        $zipPath = $backupDir.DIRECTORY_SEPARATOR.$zipFilename;

        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Gagal membuat berkas ZIP cadangan di server.');
        }

        // 1. SQL Database Dump
        $sqlContent = $this->generateSqlDump();
        $zip->addFromString('1_DATABASE_LENGKAP_TOYA_'.$dateStr.'.sql', $sqlContent);

        // 2. CSV Data Transaksi
        $ordersCsv = $this->generateOrdersCsv();
        $zip->addFromString('2_DATA_TRANSAKSI_PENJUALAN_'.$dateStr.'.csv', $ordersCsv);

        // 3. CSV Data Pelanggan
        $customersCsv = $this->generateCustomersCsv();
        $zip->addFromString('3_DATA_MASTER_PELANGGAN_'.$dateStr.'.csv', $customersCsv);

        // 4. CSV Data Keuangan
        $financeCsv = $this->generateFinanceCsv();
        $zip->addFromString('4_DATA_KEUANGAN_DAN_KAS_'.$dateStr.'.csv', $financeCsv);

        // 5. Panduan Pemulihan & Flashdisk
        $readme = "=================================================================\n"
            ."PANDUAN CADANGAN DATA TOYA+ AIR MINUM BERKUALITAS\n"
            .'Waktu Dibuat: '.now()->format('d/m/Y H:i:s')." WIB\n"
            ."=================================================================\n\n"
            ."Arsip ZIP ini berisi berkas cadangan penting untuk antisipasi risiko laptop kasir rusak:\n"
            ."1. .SQL  : Berkas database lengkap untuk pemulihan (restore) jika laptop rusak atau ganti laptop baru.\n"
            ."2. .CSV  : Data transaksi & penjualan (bisa dibuka langsung di Microsoft Excel / Google Sheets).\n"
            ."3. .CSV  : Data master kontak pelanggan & riwayat pembelian.\n"
            ."4. .CSV  : Data keuangan, pemasukan, dan pengeluaran operasional depot.\n\n"
            ."TIPS KEAMANAN PEMILIK (OWNER):\n"
            ."- Simpan berkas ini di Flashdisk terpisah atau simpan di Google Drive / Email pribadi Anda.\n"
            ."- Lakukan unduh cadangan ini minimal 1 minggu sekali atau setelah rekap akhir bulan.\n"
            ."- Untuk memulihkan data ke sistem baru, buka menu Pengaturan > Cadangan Data > Pemulihan Database.\n";
        $zip->addFromString('PETUNJUK_PENYIMPANAN_FLASHDISK.txt', $readme);

        $zip->close();

        $sizeBytes = File::size($zipPath);
        $sizeFormatted = $this->formatFileSize($sizeBytes);

        $adminName = Auth::user()?->name ?? 'Owner';
        ActivityLog::record(
            'cadangan',
            'Cadangan Paket Lengkap ZIP',
            "Membuat paket arsip lengkap cadangan [{$zipFilename}] ({$sizeFormatted}) untuk flashdisk oleh {$adminName}."
        );

        return [
            'filename' => $zipFilename,
            'path' => $zipPath,
            'size' => $sizeBytes,
            'size_formatted' => $sizeFormatted,
        ];
    }

    /**
     * Format ukuran berkas (KB, MB).
     */
    protected function formatFileSize(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2, ',', '.').' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1, ',', '.').' KB';
        }

        return $bytes.' B';
    }
}
