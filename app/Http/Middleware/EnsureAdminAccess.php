<?php

namespace App\Http\Middleware;

use App\Models\ActivityLog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminAccess
{
    /**
     * Pastikan pengguna telah login ke Admin Panel dan memiliki peran yang sesuai.
     */
    public function handle(Request $request, Closure $next, ?string $requiredRole = null): Response
    {
        if (! Auth::check()) {
            return redirect()
                ->route('admin.login')
                ->with('error', 'Silakan masuk terlebih dahulu untuk mengakses Panel Admin TOYA+.');
        }

        $user = Auth::user();

        if (isset($user->is_active) && ! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('admin.login')
                ->with('error', 'Akun Anda sedang dinonaktifkan oleh Owner.');
        }

        // Proteksi Read-Only untuk peran Manager (sesuai Flowchart Bagian 4: Tidak mengubah data / read-only)
        if (
            method_exists($user, 'isManager') &&
            $user->isManager() &&
            ! $request->isMethodSafe() &&
            ! $request->routeIs('admin.logout') &&
            ! $request->routeIs('admin.profile.update')
        ) {
            return back()->with('error', 'Mode Akses Manager (Read-Only): Akun Manager hanya digunakan untuk memantau transaksi, laporan keuangan, stok, bukti pengeluaran, dan riwayat aktivitas tanpa mengubah data.');
        }

        if ($requiredRole === 'owner' && ! $user->isOwner() && ! (method_exists($user, 'isManager') && $user->isManager())) {
            return redirect()
                ->route('admin.dashboard')
                ->with('error', 'Akses dibatasi: Modul Pengaturan hanya dapat dibuka oleh Owner atau Manager.');
        }

        // Penegakan Hak Akses Server-Side Berdasarkan Peran Pengguna (Kasir & Staf)
        $enforceResponse = $this->enforceRoleAccess($request, $user);
        if ($enforceResponse !== null) {
            return $enforceResponse;
        }

        return $next($request);
    }

    /**
     * Penegakan pembatasan hak akses di sisi server untuk peran Kasir, Staf, dan Manajemen.
     */
    protected function enforceRoleAccess(Request $request, $user): ?Response
    {
        // Admin / Owner memiliki akses penuh ke seluruh rute
        if ($user->isAdmin() || $user->isOwner()) {
            return null;
        }

        // 1. PENEGAKAN UNTUK PERAN KASIR
        if ($user->isKasir()) {
            // Jika kasir membuka /admin/dashboard, alihkan langsung ke halaman utama Kasir POS
            if ($request->routeIs('admin.dashboard')) {
                return redirect()->route('admin.kasir.index');
            }

            // Daftar pola rute yang diizinkan untuk peran Kasir
            $allowedKasirPatterns = [
                'admin.kasir.*',
                'admin.orders.*',
                'admin.customers.*',
                'admin.attendance.*',
                'admin.daily-cash.*',
                'admin.logbook.*',
                'admin.activity.*',
                'admin.couriers.mobile*',
                'admin.couriers.complete*',
                'admin.couriers.whatsapp-manifest',
                'admin.profile*',
                'admin.switch-role',
                'admin.logout',
                'admin.poll-orders',
            ];

            foreach ($allowedKasirPatterns as $pattern) {
                if ($request->routeIs($pattern)) {
                    return null;
                }
            }

            // Catat pelanggaran akses di audit log
            ActivityLog::record(
                'keamanan',
                'Akses Ilegal Ditolak',
                "Akun Kasir [{$user->name}] mencoba mengakses rute terlarang: {$request->path()}."
            );

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Akses ditolak: Akun Kasir tidak memiliki izin untuk mengakses modul ini.'], 403);
            }

            return redirect()
                ->route('admin.kasir.index')
                ->with('error', 'Akses dibatasi: Akun Kasir tidak memiliki izin untuk membuka halaman tersebut.');
        }

        // 2. PENEGAKAN UNTUK PERAN STAF
        if ($user->isStaff()) {
            // Jika staf membuka /admin/dashboard, alihkan langsung ke halaman utama Pesanan
            if ($request->routeIs('admin.dashboard')) {
                return redirect()->route('admin.orders.index');
            }

            // Daftar pola rute yang diizinkan untuk peran Staf
            $allowedStaffPatterns = [
                'admin.orders.*',
                'admin.customers.*',
                'admin.agents.*',
                'admin.couriers.*',
                'admin.attendance.*',
                'admin.activity.*',
                'admin.products-stock.*',
                'admin.stock.*',
                'admin.profile*',
                'admin.switch-role',
                'admin.logout',
                'admin.poll-orders',
            ];

            foreach ($allowedStaffPatterns as $pattern) {
                if ($request->routeIs($pattern)) {
                    return null;
                }
            }

            // Catat pelanggaran akses di audit log
            ActivityLog::record(
                'keamanan',
                'Akses Ilegal Ditolak',
                "Akun Staf [{$user->name}] mencoba mengakses rute terlarang: {$request->path()}."
            );

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Akses ditolak: Akun Staf tidak memiliki izin untuk mengakses modul ini.'], 403);
            }

            return redirect()
                ->route('admin.orders.index')
                ->with('error', 'Akses dibatasi: Akun Staf tidak memiliki izin untuk membuka halaman tersebut.');
        }

        // 3. PENEGAKAN UNTUK PERAN MANAJEMEN
        if ($user->isManager()) {
            // Manajemen tidak memiliki akses ke Kasir POS
            if ($request->routeIs('admin.kasir.*')) {
                ActivityLog::record(
                    'keamanan',
                    'Akses Ilegal Ditolak',
                    "Akun Manajemen [{$user->name}] mencoba membuka Kasir POS: {$request->path()}."
                );

                if ($request->expectsJson()) {
                    return response()->json(['message' => 'Akses ditolak untuk peran Manajemen.'], 403);
                }

                return redirect()
                    ->route('admin.dashboard')
                    ->with('error', 'Akses dibatasi: Akun Manajemen tidak memiliki wewenang ke menu Kasir POS.');
            }
        }

        return null;
    }
}
