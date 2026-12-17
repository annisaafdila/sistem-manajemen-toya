<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TankRefill extends Model
{
    public const LITERS_PER_GALLON = 19;

    protected $fillable = [
        'refill_date',
        'tank_volume_liters',
        'cost',
        'supplier_name',
        'notes',
        'expense_id',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'refill_date' => 'date',
            'tank_volume_liters' => 'integer',
            'cost' => 'integer',
            'expense_id' => 'integer',
        ];
    }

    public function expense(): BelongsTo
    {
        return $this->belongsTo(Expense::class);
    }

    /**
     * Estimasi kapasitas teoritis galon (kapasitas tangki / 19 liter).
     */
    public function theoreticalGallons(): int
    {
        if ($this->tank_volume_liters <= 0) {
            return 0;
        }

        return (int) floor($this->tank_volume_liters / self::LITERS_PER_GALLON);
    }
}
