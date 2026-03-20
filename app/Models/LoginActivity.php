<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LoginActivity extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'identifier',
        'method',
        'is_success',
        'failure_reason',
        'ip_address',
        'user_agent',
        'latitude',
        'longitude',
        'geo_accuracy_meters',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'is_success' => 'bool',
            'latitude' => 'float',
            'longitude' => 'float',
            'geo_accuracy_meters' => 'float',
            'created_at' => 'datetime',
        ];
    }
}

