<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    public const CATEGORIES = [
        'gaji' => 'Gaji & Upah Karyawan',
        'kasbon' => 'Kasbon Karyawan (Bon Pak Eko)',
        'marketing' => 'Beban Marketing & Promosi',
        'seragam' => 'Seragam & Perlengkapan Tim',
        'bensin' => 'Bahan Bakar & BBM',
        'isi_ulang_tangki' => 'Isi Ulang Air Tangki',
        'servis_kendaraan' => 'Servis & Perawatan Motor',
        'fee_agen' => 'Fee & Komisi Agen',
        'bahan_dan_kemasan' => 'Bahan & Kemasan (Tutup, Segel, Plastik)',
        'peralatan' => 'Peralatan & Perlengkapan Depot',
        'konsumsi' => 'Konsumsi & Uang Makan',
        'stok_air' => 'Pembelian Air Galon Tambahan',
        'atk' => 'ATK & Administrasi',
        'perawatan_alat' => 'Perawatan Mesin & Alat Depot',
        'listrik' => 'Listrik & Utilitas',
        'upah_dan_antar' => 'Upah dan Pengantaran',
        'bahan_baku' => 'Bahan & Kemasan',
        'perawatan' => 'Servis & Perawatan',
        'lainnya' => 'Operasional Lainnya',
    ];

    public const PRIMARY_CATEGORIES = [
        'gaji' => 'Gaji & Upah Karyawan',
        'kasbon' => 'Kasbon Karyawan (Bon Pak Eko)',
        'isi_ulang_tangki' => 'Isi Ulang Air Tangki',
        'stok_air' => 'Pembelian Air Galon Tambahan',
        'bensin' => 'Bahan Bakar & BBM',
        'servis_kendaraan' => 'Servis & Perawatan Motor',
        'fee_agen' => 'Fee & Komisi Agen',
        'bahan_dan_kemasan' => 'Bahan & Kemasan (Tutup, Segel, Plastik)',
        'marketing' => 'Beban Marketing & Promosi',
        'seragam' => 'Seragam & Perlengkapan Tim',
        'peralatan' => 'Peralatan & Perlengkapan Depot',
        'perawatan_alat' => 'Perawatan Mesin & Alat Depot',
        'konsumsi' => 'Konsumsi & Uang Makan',
        'atk' => 'ATK & Administrasi',
        'listrik' => 'Listrik & Utilitas',
    ];

    protected $fillable = [
        'category',
        'amount',
        'expense_date',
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
            'expense_date' => 'date',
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
    public static function defaultExpenses(): array
    {
        $today = now()->format('Y-m-d');

        return [
            [
                'category' => 'isi_ulang_tangki',
                'description' => 'Biaya isi tangki dari mata air',
                'amount' => 170000,
                'payment_method' => 'tunai',
                'expense_date' => $today,
                'created_by' => 'Owner',
            ],
            [
                'category' => 'bahan_dan_kemasan',
                'description' => 'Beli tutup galon, segel, dan tisu',
                'amount' => 190000,
                'payment_method' => 'tunai',
                'expense_date' => $today,
                'created_by' => 'Staff',
            ],
            [
                'category' => 'upah_dan_antar',
                'description' => 'Upah kurir & bensin antar galon',
                'amount' => 105000,
                'payment_method' => 'tunai',
                'expense_date' => $today,
                'created_by' => 'Staff',
            ],
            [
                'category' => 'perawatan_alat',
                'description' => 'Perawatan rutin mesin & filter depot',
                'amount' => 100000,
                'payment_method' => 'transfer',
                'expense_date' => $today,
                'created_by' => 'Owner',
            ],
            [
                'category' => 'lainnya',
                'description' => 'Biaya listrik & operasional depot',
                'amount' => 45000,
                'payment_method' => 'tunai',
                'expense_date' => $today,
                'created_by' => 'Staff',
            ],
        ];
    }
}
