<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | Here you may configure your settings for cross-origin resource sharing
    | or "CORS". This determines what cross-origin operations may execute
    | in web browsers. You are free to adjust these settings as needed.
    |
    | To learn more: https://developer.mozilla.org/en-US/docs/Web/HTTP/CORS
    |
    */

    'paths' => ['api/*', 'sanctum/csrf-cookie', 'broadcasting/*'],

    'allowed_methods' => ['*'],

    // SEC-19: only V2's own web app. CORS_ALLOWED_ORIGINS is a comma-separated list of
    // origins (scheme://host[:port]); it defaults to FRONTEND_URL, then APP_URL.
    // The mobile app sends no Origin header and is not affected.
    'allowed_origins' => array_values(array_filter(array_map(
        fn (string $origin) => rtrim(trim($origin), '/'),
        explode(',', (string) (env('CORS_ALLOWED_ORIGINS') ?: env('FRONTEND_URL') ?: env('APP_URL', 'http://localhost')))
    ))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [
        'Content-Disposition',
        'Content-Type',
        'X-Export-Filename',
        'X-Export-Row-Count',
        'X-Export-Sheet-Count',
    ],

    // P1-37 (OPS-14): this file is now the only CORS layer (the custom Cors middleware is gone);
    // browsers may cache a preflight for a day, as the old middleware allowed.
    'max_age' => 86400,

    'supports_credentials' => false,

];
