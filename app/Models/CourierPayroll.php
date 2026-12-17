<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourierPayroll extends Model
{
    protected $fillable = [
        'courier_id',
        'courier_name',
        'month',
        'year',
        'rate_per_gallon',
        'total_orders',
        'total_gallons',
        'base_wage',
        'additions',
        'deductions',
        'total_additions',
        'total_deductions',
        'net_wage',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'month' => 'integer',
            'year' => 'integer',
            'rate_per_gallon' => 'integer',
            'total_orders' => 'integer',
            'total_gallons' => 'integer',
            'base_wage' => 'integer',
            'additions' => 'array',
            'deductions' => 'array',
            'total_additions' => 'integer',
            'total_deductions' => 'integer',
            'net_wage' => 'integer',
        ];
    }

    public function courier(): BelongsTo
    {
        return $this->belongsTo(Courier::class);
    }
}
