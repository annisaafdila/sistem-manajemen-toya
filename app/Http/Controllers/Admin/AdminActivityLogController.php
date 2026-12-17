<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Setting;
use App\Support\AdminBootstrap;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminActivityLogController extends Controller
{
    /**
     * Halaman Logbook Harian (Catatan kegiatan kerja operasional staff).
     */
    public function index(Request $request): View
    {
        AdminBootstrap::ensureCatalogAndSettings();

        // Data contoh bawaan jika belum pernah diinisialisasi
        if (! Setting::getValue('logbook_seeded_once')) {
            if (ActivityLog::where('module', 'logbook')->count() === 0) {
                ActivityLog::create([
                    'user_name' => 'Asep',
                    'user_role' => 'staff',
                    'module' => 'logbook',
                    'action' => 'Isi ulang tangki',
                    'target_ref' => 'Isi ulang tangki',
                    'description' => 'Tangki utama diisi penuh dari mata air, 2 jam.',
                    'obstacle' => null,
                    'created_at' => now()->setTime(9, 40),
                ]);
            }
            Setting::setValue('logbook_seeded_once', '1');
        }

        $filterUser = trim((string) $request->query('filter_user', ''));

        $query = ActivityLog::where('module', 'logbook')->latest('created_at')->latest('id');

        if ($filterUser !== '') {
            $query->where('user_name', $filterUser);
        }

        $logs = $query->paginate(25)->withQueryString();

        $staffUsers = ActivityLog::where('module', 'logbook')
            ->whereNotNull('user_name')
            ->where('user_name', '!=', '')
            ->distinct()
            ->orderBy('user_name')
            ->pluck('user_name');

        return view('admin.activity.index', [
            'logs' => $logs,
            'staffUsers' => $staffUsers,
            'selectedUser' => $filterUser,
        ]);
    }

    /**
     * Tambah catatan logbook operasional harian.
     */
    public function storeNote(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'category' => ['required', 'string', 'max:100'],
            'description' => ['required', 'string', 'max:1000'],
            'user_name' => ['nullable', 'string', 'max:100'],
            'obstacle' => ['nullable', 'string', 'max:255'],
        ], [
            'category.required' => 'Pilih kategori kegiatan.',
            'description.required' => 'Kegiatan hari ini wajib diisi.',
        ]);

        $admin = Auth::user();
        $staffName = filled($data['user_name'] ?? null)
            ? trim((string) $data['user_name'])
            : ($admin?->name ?? 'Dedi');

        $adminRole = $admin?->role ?? 'staff';

        ActivityLog::create([
            'user_id' => $admin?->id,
            'user_name' => $staffName,
            'user_role' => $adminRole,
            'module' => 'logbook',
            'action' => $data['category'],
            'target_ref' => $data['category'],
            'description' => $data['description'],
            'obstacle' => filled($data['obstacle'] ?? null) ? trim((string) $data['obstacle']) : null,
            'ip_address' => $request->ip(),
        ]);

        return back()->with('success', 'Catatan logbook berhasil disimpan.');
    }

    /**
     * Ekspor data logbook harian ke file CSV.
     */
    public function exportCsv(): StreamedResponse
    {
        $filename = 'logbook-harian-toya-'.now()->format('Ymd-His').'.csv';
        $logs = ActivityLog::where('module', 'logbook')
            ->latest('created_at')
            ->latest('id')
            ->get();

        return response()->streamDownload(function () use ($logs) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF)); // UTF-8 BOM

            fputcsv($handle, ['Tanggal', 'Jam', 'Petugas', 'Kategori', 'Kegiatan Kerja', 'Kendala Lapangan']);

            foreach ($logs as $log) {
                fputcsv($handle, [
                    $log->created_at ? $log->created_at->format('d/m/Y') : '-',
                    $log->created_at ? $log->created_at->format('H:i') : '-',
                    $log->user_name ?: '-',
                    $log->action ?: ($log->target_ref ?: '-'),
                    $log->description ?: '-',
                    $log->obstacle ?: '-',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Hapus catatan logbook harian.
     */
    public function destroy(ActivityLog $activityLog): RedirectResponse
    {
        $user = Auth::user();
        if ($user && method_exists($user, 'isManager') && $user->isManager()) {
            return back()->with('error', 'Akun Manager hanya memiliki akses baca saja.');
        }

        if ($activityLog->module === 'logbook' && $activityLog->exists) {
            $activityLog->delete();
        }

        return back()->with('success', 'Catatan logbook berhasil dihapus.');
    }
}
