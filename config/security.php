<?php

return [
    /*
    |--------------------------------------------------------------------------
    | CAPTCHA Configuration
    |--------------------------------------------------------------------------
    */
    'captcha' => [
        'provider' => env('CAPTCHA_PROVIDER', 'math'), // 'google', 'hcaptcha', 'math'
        'enabled'  => env('CAPTCHA_ENABLED', true),
    ],

    'recaptcha' => [
        'key'             => env('RECAPTCHA_KEY'),
        'secret'          => env('RECAPTCHA_SECRET'),
        'score_threshold' => 0.5,
    ],

    'hcaptcha' => [
        'key'    => env('HCAPTCHA_KEY'),
        'secret' => env('HCAPTCHA_SECRET'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Login Security
    |--------------------------------------------------------------------------
    */
    'login' => [
        'max_failed_attempts'    => env('LOGIN_MAX_FAILED_ATTEMPTS', 5),
        'lockout_minutes'        => env('LOGIN_LOCKOUT_MINUTES', 30),
        'captcha_trigger_attempts' => env('LOGIN_CAPTCHA_TRIGGER_ATTEMPTS', 3),
    ],

    /*
    |--------------------------------------------------------------------------
    | Session Security
    |--------------------------------------------------------------------------
    */
    'session' => [
        'timeout_minutes' => env('SESSION_TIMEOUT_MINUTES', 60),
        'require_mfa'     => env('SESSION_REQUIRE_MFA', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Device Fingerprinting
    |--------------------------------------------------------------------------
    */
    'device_fingerprint' => [
        'enabled'        => env('DEVICE_FINGERPRINT_ENABLED', false),
        'trust_only_once' => env('DEVICE_FINGERPRINT_TRUST_ONCE', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Geofence Protection
    |--------------------------------------------------------------------------
    */
    'geofence' => [
        'enabled'       => env('GEOFENCE_ENABLED', true),
        'center_lat'    => (float) env('GEOFENCE_CENTER_LAT', 0),
        'center_lng'    => (float) env('GEOFENCE_CENTER_LNG', 0),
        'radius_meters' => (int) env('GEOFENCE_RADIUS_METERS', 20037500),
        'max_accuracy_meters' => (int) env('GEOFENCE_MAX_ACCURACY_METERS', 120),
        'max_drift_meters' => (int) env('GEOFENCE_MAX_DRIFT_METERS', 750),
    ],

    /*
    |--------------------------------------------------------------------------
    | Time-based Access Control
    |--------------------------------------------------------------------------
    */
    'access_control' => [
        'time_restrictions_enabled' => env('ACCESS_TIME_RESTRICTIONS', false),
        'allowed_hours'             => env('ACCESS_ALLOWED_HOURS', '09:00-17:00'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Audit Logging
    |--------------------------------------------------------------------------
    */
    'audit' => [
        'enabled'              => env('AUDIT_LOGGING_ENABLED', true),
        'retention_days'       => env('AUDIT_RETENTION_DAYS', 90),
        'log_successful_logins' => env('AUDIT_LOG_SUCCESSFUL_LOGINS', true),
        'log_failed_logins'    => env('AUDIT_LOG_FAILED_LOGINS', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Integration Gates
    |--------------------------------------------------------------------------
    */
    'integration' => [
        'use_geofence_gate' => env('USE_GEOFENCE_GATE', false),
    ],
];
