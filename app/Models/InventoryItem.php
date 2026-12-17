<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InventoryItem extends Model
{
    protected $fillable = [
        'code',
        'name',
        'unit',
        'purchase_price',
        'selling_price',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'purchase_price' => 'integer',
            'selling_price' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Menghitung keuntungan bersih per satuan barang (Harga Jual - Harga Beli).
     */
    public function profit(): int
    {
        return (int) $this->selling_price - (int) $this->purchase_price;
    }

    /**
     * Daftar data barang bawaan TOYA+.
     *
     * @return array<int, array{code: string, name: string, unit: string, purchase_price: int, selling_price: int, sort_order: int}>
     */
    public static function defaultItems(): array
    {
        return [
            ['code' => 'TY-101', 'name' => 'Air Isi Ulang Toya+ 7k', 'unit' => 'Galon', 'purchase_price' => 2000, 'selling_price' => 7000, 'sort_order' => 1],
            ['code' => 'TY-102', 'name' => 'Air Isi Ulang Toya+ 6k', 'unit' => 'Galon', 'purchase_price' => 2000, 'selling_price' => 6000, 'sort_order' => 2],
            ['code' => 'TY-103', 'name' => 'Air Isi Ulang Toya+ 5k', 'unit' => 'Galon', 'purchase_price' => 2000, 'selling_price' => 5000, 'sort_order' => 3],
            ['code' => 'TY-201', 'name' => 'Galon Toya+ Kran', 'unit' => 'Pcs', 'purchase_price' => 41000, 'selling_price' => 45000, 'sort_order' => 4],
            ['code' => 'TY-202', 'name' => 'Galon + Air Isi Ulang Toya+', 'unit' => 'Galon', 'purchase_price' => 43000, 'selling_price' => 50000, 'sort_order' => 5],
            ['code' => 'TY-203', 'name' => 'Galon + Air Isi Ulang Toya+', 'unit' => 'Galon', 'purchase_price' => 38000, 'selling_price' => 45000, 'sort_order' => 6],
            ['code' => 'TY-104', 'name' => 'Air Isi Ulang Toya+ 8k', 'unit' => 'Galon', 'purchase_price' => 2000, 'selling_price' => 8000, 'sort_order' => 7],
            ['code' => 'TY-105', 'name' => 'Air Isi Ulang Toya+ 10k', 'unit' => 'Galon', 'purchase_price' => 2000, 'selling_price' => 10000, 'sort_order' => 8],
        ];
    }
}
