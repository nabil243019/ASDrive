<?php

return [
    // Aplikasi mobile memakai token Bearer (bukan SPA berbasis cookie).
    'stateful' => [],

    'guard' => [],

    // Masa berlaku token dalam menit (null = tidak kedaluwarsa; JANGAN dipakai di produksi).
    'expiration' => env('SANCTUM_TOKEN_EXPIRATION', 10080),

    'token_prefix' => env('SANCTUM_TOKEN_PREFIX', ''),

    'middleware' => [
        'authenticate_session' => Laravel\Sanctum\Http\Middleware\AuthenticateSession::class,
        'encrypt_cookies' => Illuminate\Cookie\Middleware\EncryptCookies::class,
        'validate_csrf_token' => Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
    ],
];
