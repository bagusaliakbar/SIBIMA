<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Global Analytics Switch
    |--------------------------------------------------------------------------
    | Secara default hanya aktif di environment production agar tidak mengotori
    | data saat pengembangan lokal atau automated testing.
    */
    'enabled' => filter_var(
        env('ANALYTICS_ENABLED', env('APP_ENV', 'production') === 'production'),
        FILTER_VALIDATE_BOOLEAN
    ),

    /*
    |--------------------------------------------------------------------------
    | Privacy & Impersonation Exclusions
    |--------------------------------------------------------------------------
    | Secara default, tracking client-side (Cloudflare & Clarity) otomatis mati
    | saat Admin/Kaprodi memakai fitur Login As (Impersonation).
    */
    'exclude_impersonation' => filter_var(
        env('ANALYTICS_EXCLUDE_IMPERSONATION', true),
        FILTER_VALIDATE_BOOLEAN
    ),

    'exclude_roles' => array_values(array_filter(array_map(
        fn ($role) => strtolower(trim($role)),
        explode(',', (string) env('ANALYTICS_EXCLUDE_ROLES', ''))
    ))),

    /*
    |--------------------------------------------------------------------------
    | Cloudflare Web Analytics
    |--------------------------------------------------------------------------
    | Jika domain sudah diproksi Cloudflare dan Web Analytics diaktifkan di
    | dashboard Cloudflare (auto-inject), cukup biarkan auto_inject_csp = true.
    | Jika memakai manual beacon snippet, isi CLOUDFLARE_ANALYTICS_TOKEN.
    */
    'cloudflare' => [
        'token' => trim((string) env('CLOUDFLARE_ANALYTICS_TOKEN', '')),
        'auto_inject_csp' => filter_var(
            env('CLOUDFLARE_ANALYTICS_AUTO_INJECT_CSP', true),
            FILTER_VALIDATE_BOOLEAN
        ),
    ],

    /*
    |--------------------------------------------------------------------------
    | Microsoft Clarity (Heatmap & Session Replay — Strict PII Masking)
    |--------------------------------------------------------------------------
    */
    'clarity' => [
        'project_id' => trim((string) env('CLARITY_PROJECT_ID', '')),
        'strict_masking' => filter_var(
            env('CLARITY_STRICT_MASKING', true),
            FILTER_VALIDATE_BOOLEAN
        ),
    ],

    /*
    |--------------------------------------------------------------------------
    | Sentry Error Monitoring (Backend PHP Envelope API v7 + Browser JS Loader)
    |--------------------------------------------------------------------------
    | Zero-dependency agar langsung berjalan di Hostinger Shared Hosting setelah
    | git pull tanpa perlu composer install di server produksi.
    */
    'sentry' => [
        'dsn' => trim((string) env('SENTRY_LARAVEL_DSN', '')),
        'js_loader_url' => trim((string) env('SENTRY_JS_LOADER_URL', '')),
        'environment' => trim((string) env('SENTRY_ENVIRONMENT', env('APP_ENV', 'production'))),
        'release' => trim((string) env('SENTRY_RELEASE', '')),
        'send_default_pii' => filter_var(
            env('SENTRY_SEND_DEFAULT_PII', false),
            FILTER_VALIDATE_BOOLEAN
        ),
        'timeout' => max(1, (int) env('SENTRY_TIMEOUT', 2)),
        'dedup_seconds' => max(0, (int) env('SENTRY_DEDUP_SECONDS', 60)),
        'max_frames' => 40,
    ],
];
