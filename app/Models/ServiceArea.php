<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceArea extends Model
{
    protected $fillable = [
        'kecamatan',
        'desa',
        'shipping_cost',
        'delivery_schedule',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'shipping_cost' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
