<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Header keamanan standar untuk semua respons. CSP hanya untuk halaman web (bukan JSON API). */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        $h = $response->headers;
        $h->set('X-Content-Type-Options', 'nosniff');
        $h->set('X-Frame-Options', 'DENY');
        $h->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        // Aplikasi web teknisi (/app) memakai kamera (foto odometer, pindai QR) dan lokasi (pelacakan); area lain tidak.
        $h->set('Permissions-Policy', $request->is('app', 'app/*') ? 'camera=(self), microphone=(), geolocation=(self)' : 'camera=(), microphone=(), geolocation=()');
        $h->set('Cross-Origin-Opener-Policy', 'same-origin');

        if ($request->isSecure() && config('app.env') === 'production') {
            $h->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        if (! $request->is('api/*')) {
            // CDN yang dipakai dasbor: jsDelivr (Bootstrap, Leaflet, Chart.js, flatpickr), Google Fonts, ubin peta OpenStreetMap.
            $h->set('Content-Security-Policy', implode('; ', [
                "default-src 'self'",
                "script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net",
                "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://fonts.googleapis.com",
                "font-src 'self' data: https://cdn.jsdelivr.net https://fonts.gstatic.com",
                "img-src 'self' data: blob: https://tile.openstreetmap.org https://*.tile.openstreetmap.org https://cdn.jsdelivr.net",
                "connect-src 'self'",
                "worker-src 'self'",
                "manifest-src 'self'",
                "media-src 'self' blob: data:",
                "frame-ancestors 'none'",
                "base-uri 'self'",
                "form-action 'self'",
                "object-src 'none'",
            ]));
        }

        return $response;
    }
}
