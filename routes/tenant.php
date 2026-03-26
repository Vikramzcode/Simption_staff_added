<?php

declare(strict_types=1);

use App\Http\Middleware\RequirePanelAuth;
use App\Http\Controllers\Security\GeoFenceController;
use Illuminate\Support\Facades\Route;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

/*
|--------------------------------------------------------------------------
| Tenant Routes
|--------------------------------------------------------------------------
|
| Here you can register the tenant routes for your application.
| These routes are loaded by the TenantRouteServiceProvider.
|
| Feel free to customize them however you want. Good luck!
|
*/

// ── Public tenant routes (no auth required) ──────────────────────────────────
Route::middleware([
    'web',
    InitializeTenancyByDomain::class,
    PreventAccessFromCentralDomains::class,
])->group(function () {
    Route::get('/', fn () => redirect('/admin/login'));
    Route::get('/security/branding', [GeoFenceController::class, 'branding'])->name('security.branding');
    Route::post('/security/geofence/challenge', [GeoFenceController::class, 'challenge'])->name('security.geofence.challenge');
    Route::post('/security/geofence/check', [GeoFenceController::class, 'check'])->name('security.geofence.check');
});

// ── Protected panel routes (/panel/*) ────────────────────────────────────────
Route::middleware([
    'web',
    InitializeTenancyByDomain::class,
    PreventAccessFromCentralDomains::class,
    RequirePanelAuth::class,
])->prefix('panel')->name('panel.')->group(function () {

    // ── Dashboard ─────────────────────────────────────────────────────────────
    Route::get('/dashboard', \App\Livewire\Panel\Dashboard::class)->name('dashboard');

    // ── Users Module ──────────────────────────────────────────────────────────
    Route::get('/users', \App\Modules\Users\Livewire\UserList::class)->name('users.index');
    Route::get('/staff', \App\Modules\Staff\Livewire\StaffManagement::class)->name('staff.index');

    // ── Security Module ───────────────────────────────────────────────────────
    Route::get('/security',               \App\Modules\Security\Livewire\SecurityCenter::class)->name('security.center');
    Route::get('/security/login-attempts', \App\Modules\Security\Livewire\LoginAttempts::class)->name('security.login-attempts');
    Route::get('/security/settings',      \App\Modules\Security\Livewire\SecuritySettings::class)->name('security.settings');
    Route::post('/security/geofence/ping', [GeoFenceController::class, 'ping'])->name('security.geofence.ping');

    // ── Module Marketplace (Phase 3) ──────────────────────────────────────────
    // Route::get('/modules',            \App\Livewire\Panel\Modules\Marketplace::class)->name('modules.marketplace');

    // ── Settings (Phase 4) ────────────────────────────────────────────────────
    // Route::get('/settings/general',   \App\Livewire\Panel\Settings\General::class)->name('settings.general');
    // Route::get('/settings/login',     \App\Livewire\Panel\Settings\LoginMethods::class)->name('settings.login');
    // Route::get('/settings/security',  \App\Livewire\Panel\Settings\Security::class)->name('settings.security');
});
