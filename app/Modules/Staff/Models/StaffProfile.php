<?php

declare(strict_types=1);

namespace App\Modules\Staff\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'department_id',
        'staff_type_id',
        'employee_code',
        'designation',
        'joined_on',
        'permission_visibility',
        'visible_permissions',
    ];

    protected $casts = [
        'joined_on' => 'date',
        'visible_permissions' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(StaffDepartment::class, 'department_id');
    }

    public function staffType(): BelongsTo
    {
        return $this->belongsTo(StaffType::class, 'staff_type_id');
    }
}
