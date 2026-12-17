<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Income extends Model
{
    public const PRIMARY_CATEGORIES = [
        'jual_galon_bekas' => 'Jual galon bekas',
        'bayar_kasbon' => 'Pembayaran kasbon karyawan',
        'jasa_antar' => 'Jasa antar pihak lain',
        'penjualan_aksesoris' => 'Penjualan tutup, segel & aksesoris',
        'donasi' => 'Donasi atau bantuan',
        'tambahan_modal' => 'Tambahan modal',
        'pengembalian_pemasok' => 'Pengembalian pemasok',
    ];

    public const CATEGORIES = [
        'jual_galon_bekas' => 'Jual galon bekas',
        'bayar_kasbon' => 'Pembayaran kasbon karyawan',
        'jasa_antar' => 'Jasa antar pihak lain',
        'penjualan_aksesoris' => 'Penjualan tutup, segel & aksesoris',
        'donasi' => 'Donasi atau bantuan',
        'tambahan_modal' => 'Tambahan modal',
        'pengembalian_pemasok' => 'Pengembalian pemasok',
        // Legacy keys
        'lainnya' => 'Pemasukan Tambahan',
        'galon_kosong' => 'Jual galon bekas',
        'tutup_segel' => 'Penjualan Tutup & Segel',
        'tisu_galon' => 'Penjualan Tisu Galon',
        'cuci_toren' => 'Jasa Cuci Galon & Toren',
        'dispenser_pompa' => 'Servis / Sewa Dispenser & Pompa',
        'aksesoris' => 'Kran, Rak & Aksesoris',
    ];

    protected $fillable = [
        'category',
        'amount',
        'income_date',
        'description',
        'payment_method',
        'receipt_path',
        'created_by',
        'is_imported',
        'import_batch_id',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'income_date' => 'date',
            'is_imported' => 'boolean',
        ];
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? ucfirst(str_replace('_', ' ', (string) $this->category));
    }

    public function paymentMethodLabel(): string
    {
        return match (strtolower((string) $this->payment_method)) {
            'transfer' => 'Transfer',
            default => 'Tunai',
        };
    }

    /**
     * Data contoh bawaan sesuai spesifikasi operasional.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function defaultIncomes(): array
    {
        $today = now()->format('Y-m-d');

        return [
            [
                'category' => 'jual_galon_bekas',
                'description' => 'Jual 5 galon bekas yang rusak',
                'amount' => 75000,
                'payment_method' => 'tunai',
                'income_date' => $today,
                'created_by' => 'Staff',
            ],
            [
                'category' => 'jasa_antar',
                'description' => 'Jasa antar titipan pihak lain',
                'amount' => 30000,
                'payment_method' => 'tunai',
                'income_date' => $today,
                'created_by' => 'Staff',
            ],
            [
                'category' => 'donasi',
                'description' => 'Donasi atau bantuan operasional',
                'amount' => 200000,
                'payment_method' => 'transfer',
                'income_date' => $today,
                'created_by' => 'Owner',
            ],
        ];
    }
}
