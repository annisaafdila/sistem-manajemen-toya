<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Agent extends Model
{
    use HasFactory;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'phone',
        'service_area',
        'special_price',
        'monthly_gallons',
        'loaned_gallons',
        'debt',
        'address',
        'notes',
        'is_active',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'special_price' => 'integer',
        'monthly_gallons' => 'integer',
        'loaned_gallons' => 'integer',
        'debt' => 'integer',
        'is_active' => 'boolean',
    ];

    /**
     * Data contoh bawaan sesuai spesifikasi operasional.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function defaultAgents(): array
    {
        return [
            [
                'name' => 'Warung Asep',
                'phone' => '0857-1010-3345',
                'service_area' => 'Dusun 3',
                'special_price' => 6000,
                'monthly_gallons' => 66,
                'debt' => 0,
                'is_active' => true,
            ],
            [
                'name' => 'Toko Berkah',
                'phone' => '0812-1000-2001',
                'service_area' => 'Dusun 1',
                'special_price' => 6000,
                'monthly_gallons' => 54,
                'debt' => 0,
                'is_active' => true,
            ],
            [
                'name' => 'Warung Bu Eha',
                'phone' => '0813-1000-2002',
                'service_area' => 'Dusun 2',
                'special_price' => 6000,
                'monthly_gallons' => 54,
                'debt' => 0,
                'is_active' => true,
            ],
            [
                'name' => 'Kios Jaya',
                'phone' => '0857-1000-2003',
                'service_area' => 'Dusun 3',
                'special_price' => 7000,
                'monthly_gallons' => 54,
                'debt' => 85000,
                'is_active' => true,
            ],
        ];
    }

    /**
     * Generate tautan chat WhatsApp resmi untuk agen.
     */
    public function whatsappUrl(): string
    {
        $cleanPhone = preg_replace('/[^0-9]/', '', (string) $this->phone);
        if (str_starts_with($cleanPhone, '0')) {
            $cleanPhone = '62'.substr($cleanPhone, 1);
        }

        $text = "Halo {$this->name}, salam dari Depot Air Minum TOYA+.";

        return 'https://wa.me/'.$cleanPhone.'?text='.urlencode($text);
    }
}
