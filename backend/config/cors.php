<?php

// Ganti file config/cors.php di backend dengan ini.
// Di .env backend (pisahkan dengan koma, tanpa spasi):
// CORS_ALLOWED_ORIGINS=https://samira.vercel.app,https://domain-anda.com
// Jika kosong, semua origin diizinkan (cukup untuk API publik read-only).

$origins = array_values(array_filter(array_map('trim', explode(',', (string) env('CORS_ALLOWED_ORIGINS', '')))));

return [
    'paths' => ['api/*'],
    'allowed_methods' => ['*'],
    'allowed_origins' => $origins ?: ['*'],
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['*'],
    'exposed_headers' => [],
    'max_age' => 86400,
    'supports_credentials' => false,
];
