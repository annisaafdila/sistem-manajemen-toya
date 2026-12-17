<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AgentRegistration extends Model
{
    public const BUSINESS_TYPES = [
        'kantor' => 'Kantor / Instansi',
        'kos' => 'Kos / Asrama / Kontrakan',
        'warung' => 'Warung / Toko Kelontong',
        'lainnya' => 'Lainnya',
    ];

    public const STATUSES = [
        'menunggu_verifikasi' => 'Menunggu Verifikasi',
        'disetujui' => 'Disetujui (Agen Aktif)',
        'ditolak' => 'Ditolak',
    ];

    protected $fillable = [
        'registration_code',
        'applicant_name',
        'business_name',
        'business_type',
        'phone',
        'service_area',
        'address',
        'weekly_estimate',
        'notes',
        'status',
        'admin_notes',
        'reviewed_by',
        'reviewed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'weekly_estimate' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * Label jenis usaha calon Agen TOYA.
     */
    public function businessTypeLabel(): string
    {
        return self::BUSINESS_TYPES[$this->business_type] ?? ucfirst((string) $this->business_type);
    }

    /**
     * Label status verifikasi pendaftaran agen.
     */
    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }

    /**
     * Susun teks pesan WhatsApp resmi untuk dikirim ke Admin TOYA+.
     */
    public function whatsappMessage(): string
    {
        $area = $this->service_area ?: '-';
        $notes = trim((string) $this->notes) !== '' ? trim((string) $this->notes) : '-';

        return implode("\n", [
            'Halo Admin TOYA+, saya telah mengisi formulir pendaftaran *Agen TOYA*:',
            '',
            "Kode Daftar : *{$this->registration_code}*",
            "Nama Pendaftar : {$this->applicant_name}",
            "Nama Usaha/Tempat : {$this->business_name}",
            "Kategori : {$this->businessTypeLabel()}",
            "No. WhatsApp : {$this->phone}",
            "Wilayah : {$area}",
            "Alamat : {$this->address}",
            "Estimasi Kebutuhan : {$this->weekly_estimate} galon / minggu",
            "Catatan/Jadwal : {$notes}",
            '',
            'Mohon verifikasi dan konfirmasi jadwal pengantaran Agen TOYA. Terima kasih.',
        ]);
    }

    /**
     * URL WhatsApp menuju nomor admin TOYA+ lengkap dengan detail pendaftaran.
     */
    public function whatsappUrl(): string
    {
        $adminWa = Order::normalizePhone((string) Setting::getValue('admin_wa', env('TOYA_ADMIN_WA', '085176906860')));

        return "https://wa.me/{$adminWa}?text=".urlencode($this->whatsappMessage());
    }
}
