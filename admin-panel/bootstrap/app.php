<?php

use App\Exceptions\BookingException;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\PilihGuardSesi;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Exceptions\InvalidSignatureException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => EnsureRole::class,
        ]);

        $middleware->append(SecurityHeaders::class);

        // Pilih guard (admin/teknisi) sebelum middleware lain membaca pengguna.
        $middleware->web(prepend: [PilihGuardSesi::class]);

        // Di belakang proxy/load balancer (Nginx, Cloudflare): isi TRUSTED_PROXIES (IP dipisah koma atau "*").
        if ($proxies = env('TRUSTED_PROXIES')) {
            $middleware->trustProxies(at: $proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }

        // Pengguna web yang belum masuk diarahkan ke halaman Masuk.
        $middleware->redirectGuestsTo(fn () => route('login'));
        // Pengguna web yang sudah masuk diarahkan ke dasbor.
        $middleware->redirectUsersTo(fn () => route(\Illuminate\Support\Facades\Auth::guard(PilihGuardSesi::ADMIN)->check() || ! \Illuminate\Support\Facades\Auth::guard(PilihGuardSesi::TEKNISI)->check() ? 'admin.dashboard' : 'app.home'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Semua permintaan /api/* selalu dijawab dalam format JSON yang konsisten.
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson()
        );

        $exceptions->render(function (InvalidSignatureException $e, Request $request) {
            return $request->is('api/*') ? null : response(\App\Http\Controllers\Admin\EmailVerificationController::expired(), 403);
        });

        // Formulir kedaluwarsa (token CSRF tidak cocok), mis. halaman login lama dikirim setelah login/logout di tab lain.
        // Daripada "419 PAGE EXPIRED" mentah, arahkan kembali dengan pesan Indonesia yang jelas.
        // (Laravel mengubah TokenMismatchException menjadi HttpException 419 sebelum pemroses ini dipanggil.)
        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return null;
            }

            // Terlalu banyak percobaan masuk: pesan Indonesia di halaman masuk, bukan "429 TOO MANY REQUESTS" mentah.
            if ($e->getStatusCode() === 429 && $request->is('masuk')) {
                $detik = max(1, (int) ($e->getHeaders()['Retry-After'] ?? 60));

                return redirect()->route('login')->withInput($request->only('email'))
                    ->withErrors(['email' => "Terlalu banyak percobaan masuk untuk akun ini. Coba lagi sekitar {$detik} detik lagi."]);
            }

            if ($e->getStatusCode() !== 419) {
                return null;
            }

            if ($request->is('masuk')) {
                $admin = \Illuminate\Support\Facades\Auth::guard(PilihGuardSesi::ADMIN)->check();
                if ($admin || \Illuminate\Support\Facades\Auth::guard(PilihGuardSesi::TEKNISI)->check()) {
                    $home = $admin ? route('admin.dashboard') : route('app.home');

                    return redirect($home)->with('success', 'Anda sudah masuk.');
                }

                return redirect()->route('login')->withErrors(['email' => 'Halaman login sudah kedaluwarsa (mungkin ada login atau logout di tab lain). Silakan masuk lagi.']);
            }

            return back()->withInput($request->except(['password', 'password_confirmation', 'current_password', '_token']))
                ->with('error', 'Halaman sudah kedaluwarsa. Data belum tersimpan; silakan coba kirim sekali lagi.');
        });

        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['message' => 'Sesi tidak valid atau telah berakhir. Silakan masuk kembali.'], 401);
            }

            return null;
        });

        $exceptions->render(function (ModelNotFoundException|NotFoundHttpException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['message' => 'Data yang diminta tidak ditemukan.'], 404);
            }

            return null;
        });

        $exceptions->render(function (BookingException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(array_merge([
                    'message' => $e->getMessage(),
                    'code' => $e->errorCode(),
                ], $e->extra() ? ['extra' => $e->extra()] : []), $e->status());
            }

            return null;
        });

        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            if (($request->is('api/*') || $request->expectsJson()) && $e->getStatusCode() === 403) {
                return response()->json(['message' => 'Anda tidak memiliki izin untuk melakukan tindakan ini.'], 403);
            }

            return null;
        });
    })
    ->create();
