<?php

/*
| CORS untuk REST API. Aplikasi Android tidak memakai CORS (bukan peramban), sehingga
| secara bawaan TIDAK ada origin yang diizinkan. Jika suatu hari ada klien web terpisah,
| isi CORS_ALLOWED_ORIGINS di .env dengan daftar origin dipisah koma (tanpa tanda bintang).
*/
return [
    'paths' => ['api/*'],
    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],
    'allowed_origins' => array_values(array_filter(array_map('trim', explode(',', (string) env('CORS_ALLOWED_ORIGINS', ''))))),
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['Content-Type', 'Authorization', 'Accept', 'X-Requested-With'],
    'exposed_headers' => [],
    'max_age' => 600,
    'supports_credentials' => false,
];
