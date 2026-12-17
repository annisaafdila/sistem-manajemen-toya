<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Services\DatabaseBackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminBackupController extends Controller
{
    public function __construct(
        protected DatabaseBackupService $backupService
    ) {}

    /**
     * Mengunduh dump database langsung ke peramban pengguna.
     */
    public function downloadDirect(): StreamedResponse
    {
        $user = Auth::user();
        if ($user && method_exists($user, 'isManager') && $user->isManager()) {
            abort(403, 'Akses ditolak.');
        }

        $filename = 'backup-toya-'.now()->format('Y-m-d_His').'.sql';
        $sqlContent = $this->backupService->generateSqlDump();

        ActivityLog::record(
            'cadangan',
            'Unduh Cadangan Langsung',
            "Mengunduh berkas dump database [{$filename}] langsung oleh ".($user?->name ?? 'Admin').'.'
        );

        return response()->streamDownload(function () use ($sqlContent) {
            echo $sqlContent;
        }, $filename, [
            'Content-Type' => 'application/sql',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    /**
     * Mengunduh cadangan seluruh data transaksi penjualan ke format Excel/CSV.
     */
    public function exportOrdersCsv(): StreamedResponse
    {
        $filename = 'cadangan-transaksi-toya-'.now()->format('Y-m-d_His').'.csv';
        $csv = $this->backupService->generateOrdersCsv();

        ActivityLog::record(
            'cadangan',
            'Ekspor CSV Transaksi',
            "Mengunduh berkas cadangan transaksi [{$filename}] oleh ".(Auth::user()?->name ?? 'Admin').'.'
        );

        return response()->streamDownload(function () use ($csv) {
            echo $csv;
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    /**
     * Mengunduh cadangan seluruh data kontak pelanggan ke format Excel/CSV.
     */
    public function exportCustomersCsv(): StreamedResponse
    {
        $filename = 'cadangan-pelanggan-toya-'.now()->format('Y-m-d_His').'.csv';
        $csv = $this->backupService->generateCustomersCsv();

        ActivityLog::record(
            'cadangan',
            'Ekspor CSV Pelanggan',
            "Mengunduh berkas cadangan pelanggan [{$filename}] oleh ".(Auth::user()?->name ?? 'Admin').'.'
        );

        return response()->streamDownload(function () use ($csv) {
            echo $csv;
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    /**
     * Mengunduh cadangan seluruh data keuangan dan kas ke format Excel/CSV.
     */
    public function exportFinanceCsv(): StreamedResponse
    {
        $filename = 'cadangan-keuangan-toya-'.now()->format('Y-m-d_His').'.csv';
        $csv = $this->backupService->generateFinanceCsv();

        ActivityLog::record(
            'cadangan',
            'Ekspor CSV Keuangan',
            "Mengunduh berkas cadangan keuangan [{$filename}] oleh ".(Auth::user()?->name ?? 'Admin').'.'
        );

        return response()->streamDownload(function () use ($csv) {
            echo $csv;
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    /**
     * Mengunduh paket arsip lengkap (ZIP: SQL Database + CSV Transaksi, Pelanggan & Keuangan)
     * dalam 1-klik untuk disimpan ke flashdisk / laptop owner.
     */
    public function exportFullZip(): BinaryFileResponse|RedirectResponse
    {
        try {
            $zipData = $this->backupService->createFullZipBackup();

            return response()->download($zipData['path'], $zipData['filename'], [
                'Content-Type' => 'application/zip',
            ])->deleteFileAfterSend(true);
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal membuat paket cadangan ZIP: '.$e->getMessage());
        }
    }

    /**
     * Membuat berkas cadangan baru yang disimpan di server.
     */
    public function create(): RedirectResponse
    {
        $user = Auth::user();
        if ($user && method_exists($user, 'isManager') && $user->isManager()) {
            return back()->with('error', 'Akun Manager hanya memiliki akses baca saja.');
        }

        try {
            $backup = $this->backupService->createBackupFile('manual');

            return back()->with('success', "Berkas cadangan {$backup['filename']} ({$backup['size_formatted']}) berhasil dibuat dan disimpan di server.");
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal membuat cadangan database: '.$e->getMessage());
        }
    }

    /**
     * Mengunduh berkas cadangan yang sudah tersimpan di server.
     */
    public function downloadFile(string $filename): BinaryFileResponse|RedirectResponse
    {
        $safeFilename = basename($filename);
        $fullPath = DatabaseBackupService::getBackupDir().DIRECTORY_SEPARATOR.$safeFilename;

        if (! File::exists($fullPath)) {
            return back()->with('error', 'Berkas cadangan tidak ditemukan di server.');
        }

        ActivityLog::record(
            'cadangan',
            'Unduh Berkas Cadangan',
            "Mengunduh berkas [{$safeFilename}] dari server oleh ".(Auth::user()?->name ?? 'Admin').'.'
        );

        return response()->download($fullPath, $safeFilename, [
            'Content-Type' => 'application/sql',
        ]);
    }

    /**
     * Menghapus berkas cadangan dari server.
     */
    public function destroy(string $filename): RedirectResponse
    {
        $user = Auth::user();
        if ($user && method_exists($user, 'isManager') && $user->isManager()) {
            return back()->with('error', 'Akun Manager hanya memiliki akses baca saja.');
        }

        $safeFilename = basename($filename);
        $fullPath = DatabaseBackupService::getBackupDir().DIRECTORY_SEPARATOR.$safeFilename;

        if (File::exists($fullPath)) {
            File::delete($fullPath);

            ActivityLog::record(
                'cadangan',
                'Hapus Berkas Cadangan',
                "Menghapus berkas cadangan [{$safeFilename}] oleh ".($user?->name ?? 'Admin').'.'
            );

            return back()->with('success', "Berkas cadangan {$safeFilename} berhasil dihapus.");
        }

        return back()->with('error', 'Berkas cadangan tidak ditemukan.');
    }

    /**
     * Memulihkan (restore) database dari berkas SQL yang diunggah dengan proteksi 2 langkah.
     */
    public function restore(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if (! $user || ! method_exists($user, 'isOwner') || ! $user->isOwner()) {
            return back()->with('error', 'Hanya akun Pemilik (Owner) yang memiliki wewenang untuk memulihkan database.');
        }

        $request->validate([
            'backup_file' => ['required', 'file', 'max:51200'], // max 50MB
            'confirm_text' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'backup_file.required' => 'Pilih berkas cadangan database (.sql) yang akan dipulihkan.',
            'confirm_text.required' => 'Ketik kata konfirmasi PULIHKAN.',
            'password.required' => 'Masukkan kata sandi akun Anda untuk konfirmasi.',
        ]);

        // Langkah 1 Verifikasi: Kata konfirmasi harus 'PULIHKAN'
        if (trim($request->confirm_text) !== 'PULIHKAN') {
            return back()->with('error', 'Konfirmasi pemulihan gagal. Anda harus mengetik kata "PULIHKAN" persis dalam huruf kapital.');
        }

        // Langkah 2 Verifikasi: Kata sandi pengguna saat ini
        if (! Hash::check($request->password, $user->password)) {
            return back()->with('error', 'Kata sandi Anda salah. Tindakan pemulihan database dibatalkan demi keamanan.');
        }

        $file = $request->file('backup_file');
        $ext = strtolower($file->getClientOriginalExtension());
        if (! in_array($ext, ['sql', 'txt'], true)) {
            return back()->with('error', 'Format berkas tidak valid. Harap unggah berkas berekstensi .sql.');
        }

        try {
            $sqlContent = File::get($file->getRealPath());
            $this->backupService->restoreFromSql($sqlContent);

            return back()->with('success', 'Database berhasil dipulihkan dari berkas cadangan. Data telah kembali ke kondisi saat cadangan dibuat.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Terjadi kesalahan saat memulihkan database: '.$e->getMessage());
        }
    }
}
