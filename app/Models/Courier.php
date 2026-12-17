<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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
}
