<?php

declare(strict_types=1);

namespace App\Modules\Staff;

use App\Contracts\ModuleInterface;

class StaffModule implements ModuleInterface
{
    public static function id(): string
    {
        return 'staff';
    }

    public static function name(): string
    {
        return 'Staff Management';
    }

    public static function description(): string
    {
        return 'Manage staff profiles, staff types, departments, and permission visibility in one place.';
    }

    public static function icon(): string
    {
        return 'heroicon-o-identification';
    }

    public static function color(): string
    {
        return '#0EA5A4';
    }

    public static function version(): string
    {
        return '1.0.0';
    }

    public static function navGroup(): string
    {
        return 'Users';
    }

    public static function navOrder(): int
    {
        return 6;
    }

    public static function routes(): void
    {
        // Tenant route is registered in routes/tenant.php to stay consistent with current architecture.
    }

    public static function dashboardWidgets(): array
    {
        return [];
    }

    public static function permissions(): array
    {
        return [
            'view_staff',
            'manage_staff_profiles',
            'manage_staff_departments',
            'manage_staff_types',
            'view_staff_permission_visibility',
            'manage_staff_permission_visibility',
        ];
    }

    public static function migrationsPath(): string
    {
        return app_path('Modules/Staff/Database/Migrations');
    }
}
