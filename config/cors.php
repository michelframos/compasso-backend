<?php

// Aceita uma ou várias origens separadas por vírgula (ex.: domínio com e sem "www").
$splitOrigins = static fn (?string $value): array => array_map(
    static fn (string $origin) => rtrim(trim($origin), '/'),
    explode(',', (string) $value),
);

$frontendOrigins = array_values(array_unique(array_filter([
    ...$splitOrigins(env('APP_FRONTEND_URL', 'http://localhost:5173')),
    ...$splitOrigins(env('FRONTEND_SITE_URL', 'http://localhost:5175')),
    'http://localhost:5173',
    'http://127.0.0.1:5173',
    'http://localhost:5174',
    'http://127.0.0.1:5174',
    'http://localhost:5175',
    'http://127.0.0.1:5175',
])));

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

    'paths' => [
        'api/*',
        'sanctum/csrf-cookie',
        'docs',
        'docs/*',
        'api/documentation',
        'api/documentation/*',
    ],

    'allowed_methods' => ['*'],

    'allowed_origins' => $frontendOrigins,

    'allowed_origins_patterns' => [
        '#^https?://(localhost|127\.0\.0\.1)(:\d+)?$#',
    ],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => true,

];
