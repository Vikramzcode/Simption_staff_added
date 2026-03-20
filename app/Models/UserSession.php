<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserSession extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'session_id',
        'method',
        'ip_address',
        'user_agent',
        'login_latitude',
        'login_longitude',
        'last_latitude',
        'last_longitude',
        'last_geo_accuracy_meters',
        'last_geo_checked_at',
        'logged_in_at',
        'logged_out_at',
        'last_activity_at',
    ];

    protected function casts(): array
    {
        return [
            'login_latitude' => 'float',
            'login_longitude' => 'float',
            'last_latitude' => 'float',
            'last_longitude' => 'float',
            'last_geo_accuracy_meters' => 'float',
            'last_geo_checked_at' => 'datetime',
            'logged_in_at' => 'datetime',
            'logged_out_at' => 'datetime',
            'last_activity_at' => 'datetime',
        ];
    }
}

