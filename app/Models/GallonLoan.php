<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GallonLoan extends Model
{
    protected $fillable = [
        'customer_id',
        'order_id',
        'customer_name',
        'customer_phone',
        'quantity_loaned',
        'quantity_returned',
        'loan_date',
        'returned_date',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity_loaned' => 'integer',
            'quantity_returned' => 'integer',
            'loan_date' => 'date',
            'returned_date' => 'date',
        ];
    }

    public function remainingQty(): int
    {
        return max(0, $this->quantity_loaned - $this->quantity_returned);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'kembali' => 'Sudah Kembali Semua',
            'sebagian_kembali' => 'Kembali Sebagian',
            default => 'Masih Dipinjam Pelanggan',
        };
    }
}
