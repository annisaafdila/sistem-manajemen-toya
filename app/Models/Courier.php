<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class Courier extends Model
{
    public const ROLES = [
        'Pengantar' => 'Pengantar',
        'Staff Depot' => 'Staff Depot',
        'Kasir' => 'Kasir',
    ];

    protected $fillable = [
        'name',
        'role_title',
        'phone',
        'vehicle_info',
        'assigned_area',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * Daftar staff / pengantar bawaan TOYA+.
     *
     * @return array<int, array{name: string, role_title: string, phone: ?string, vehicle_info: ?string, assigned_area: ?string, is_active: bool, notes: ?string}>
     */
    public static function defaultCouriers(): array
    {
        return [
            [
                'name' => 'Dedi',
                'role_title' => 'Pengantar',
                'phone' => null,
                'vehicle_info' => 'Motor Roda 2',
                'assigned_area' => 'Area Sekitar Depot (Radius ≤ 3 km)',
                'is_active' => true,
                'notes' => 'Pengantar galon harian',
            ],
            [
                'name' => 'Asep',
                'role_title' => 'Pengantar',
                'phone' => null,
                'vehicle_info' => 'Motor Box / Roda 3',
                'assigned_area' => 'Desa Sukamaju',
                'is_active' => true,
                'notes' => 'Pengantar rute luar depot',
            ],
            [
                'name' => 'Rini',
                'role_title' => 'Staff Depot',
                'phone' => null,
                'vehicle_info' => 'Kasir & Depot',
                'assigned_area' => 'Depot TOYA+',
                'is_active' => true,
                'notes' => 'Layanan kasir & pengisian depot',
            ],
        ];
    }

    /**
     * Format nomor WhatsApp untuk ditampilkan di UI.
     */
    public function displayPhone(): string
    {
        $raw = trim((string) $this->phone);
        if ($raw === '') {
            return '-';
        }

        if (str_starts_with($raw, '62')) {
            return '0'.substr($raw, 2);
        }

        return $raw;
    }

    /**
     * Menghasilkan tautan WhatsApp ke staff/pengantar jika nomor tersedia.
     */
    public function whatsappUrl(?string $message = null): string
    {
        $raw = trim((string) $this->phone);
        if ($raw === '') {
            return '#';
        }

        $phone = Order::normalizePhone($raw);
        $url = 'https://wa.me/'.$phone;

        if (! empty($message)) {
            $url .= '?text='.rawurlencode($message);
        }

        return $url;
    }

    /**
     * Memastikan setiap pengantar/staff aktif memiliki akun login di tabel users.
     */
    public static function syncAllMissingUserAccounts(): void
    {
        if (! Schema::hasTable('couriers') || ! Schema::hasTable('users')) {
            return;
        }

        $activeCouriers = self::query()->where('is_active', true)->orderBy('id')->get();
        foreach ($activeCouriers as $courier) {
            $normalized = mb_strtolower(trim((string) $courier->name));
            if ($normalized === '') {
                continue;
            }

            $exists = User::query()
                ->whereRaw('LOWER(name) = ?', [$normalized])
                ->exists();

            if (! $exists) {
                self::syncUserAccount($courier);
            }
        }
    }

    /**
     * Membuat atau menyinkronkan akun login User untuk staff/pengantar.
     */
    public static function syncUserAccount(self $courier, ?string $oldName = null, string $customEmail = '', string $customPassword = ''): string
    {
        if (! Schema::hasTable('users')) {
            return '';
        }

        $userRole = strcasecmp(trim((string) $courier->role_title), 'Kasir') === 0 ? 'kasir' : 'staff';
        $linkedUser = null;

        if ($customEmail === '') {
            if ($oldName !== null && trim($oldName) !== '') {
                $linkedUser = self::findMatchingUser($oldName);
            }
            if (! $linkedUser) {
                $linkedUser = self::findMatchingUser((string) $courier->name);
            }
        }

        if ($linkedUser) {
            $linkedUser->update([
                'name' => $courier->name,
                'phone' => $courier->phone ?? $linkedUser->phone,
                'role' => $userRole,
                'is_active' => (bool) $courier->is_active,
            ]);

            return $oldName === null ? " Akun login terhubung: {$linkedUser->email}." : '';
        }

        if (! $courier->is_active) {
            return '';
        }

        $email = $customEmail !== '' ? $customEmail : self::generateUniqueUserEmail((string) $courier->name);
        $plainPassword = $customPassword !== ''
            ? $customPassword
            : ($userRole === 'kasir' ? 'kasir123' : 'staff123');

        User::create([
            'name' => $courier->name,
            'email' => $email,
            'phone' => $courier->phone,
            'role' => $userRole,
            'password' => Hash::make($plainPassword),
            'is_active' => true,
        ]);

        return " Akun login otomatis dibuat (Email: {$email} | Password: {$plainPassword}).";
    }

    /**
     * Mencari akun pengguna staff/kasir yang namanya cocok dengan pengantar.
     */
    public static function findMatchingUser(string $name): ?User
    {
        $normalized = mb_strtolower(trim($name));
        if ($normalized === '') {
            return null;
        }

        return User::query()
            ->whereIn('role', ['staff', 'kasir'])
            ->whereRaw('LOWER(name) = ?', [$normalized])
            ->first();
    }

    /**
     * Membuat alamat email login unik untuk pengantar baru.
     */
    public static function generateUniqueUserEmail(string $name): string
    {
        $base = Str::slug($name, '.');
        if ($base === '') {
            $base = 'kurir';
        }

        $candidate = "{$base}@toyaplus.id";
        $suffix = 2;

        while (User::where('email', $candidate)->exists()) {
            $candidate = "{$base}{$suffix}@toyaplus.id";
            $suffix++;
        }

        return $candidate;
    }
}
