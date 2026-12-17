<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockLog extends Model
{
    protected $fillable = [
        'stock_type',
        'movement_type',
        'quantity',
        'balance_after',
        'order_id',
        'description',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'balance_after' => 'integer',
        ];
    }

    public function stockTypeLabel(): string
    {
        return match ($this->stock_type) {
            'air_siap_jual' => 'Stok Air Isi Siap Jual',
            'galon_kosong' => 'Stok Galon Kosong TOYA+',
            default => ucfirst(str_replace('_', ' ', (string) $this->stock_type)),
        };
    }

    public function movementTypeLabel(): string
    {
        return match ($this->movement_type) {
            'masuk' => 'Stok Masuk (+)',
            'keluar' => 'Stok Keluar (-)',
            'penyesuaian' => 'Penyesuaian Manual',
            default => ucfirst((string) $this->movement_type),
        };
    }
}
