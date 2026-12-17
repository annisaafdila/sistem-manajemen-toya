<?php

namespace App\Console\Commands;

use App\Services\DatabaseBackupService;
use Illuminate\Console\Command;

class BackupDatabaseCommand extends Command
{
    /**
     * Nama dan signature perintah Artisan.
     *
     * @var string
     */
    protected $signature = 'app:backup-database {--clean-only : Hanya membersihkan cadangan lama tanpa membuat yang baru}';

    /**
     * Deskripsi perintah Artisan.
     *
     * @var string
     */
    protected $description = 'Membuat cadangan database TOYA+ otomatis dan membersihkan cadangan lebih dari 30 hari';

    /**
     * Jalankan perintah.
     */
    public function handle(DatabaseBackupService $backupService): int
    {
        $this->info('Memulai proses cadangan database TOYA+...');

        if (! $this->option('clean-only')) {
            try {
                $backup = $backupService->createBackupFile('otomatis');
                $this->info("✓ Berkas cadangan berhasil dibuat: {$backup['filename']} ({$backup['size_formatted']})");
            } catch (\Throwable $e) {
                $this->error("✗ Gagal membuat berkas cadangan: {$e->getMessage()}");

                return self::FAILURE;
            }
        }

        // Pembersihan retensi 30 hari
        $deleted = $backupService->cleanOldBackups(30);
        if ($deleted > 0) {
            $this->info("✓ Membersihkan {$deleted} berkas cadangan lama (retensi 30 hari).");
        } else {
            $this->info('✓ Tidak ada berkas cadangan lama yang perlu dibersihkan.');
        }

        $this->info('Proses cadangan database selesai dengan sukses.');

        return self::SUCCESS;
    }
}
