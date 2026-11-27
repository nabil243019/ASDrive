<?php

namespace App\Providers;

use App\Models\AppNotification;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // Pembatas laju bernama (tidak berbagi hitungan dengan rute lain).
        // Login: ketat per AKUN (anti tebak sandi), longgar per IP (kantor memakai satu IP Wi-Fi untuk banyak karyawan;
        // batas lama 6/menit per IP memblokir karyawan ketujuh yang masuk dalam semenit).
        RateLimiter::for('masuk', function (Request $request) {
            $akun = Str::lower(trim((string) $request->input('email')));

            return [
                Limit::perMinute(60)->by('masuk-ip|'.$request->ip()),
                Limit::perMinute(6)->by('masuk-akun|'.$akun.'|'.$request->ip()),
            ];
        });

        // URL berbahasa Indonesia: /admin/kendaraan/buat, /admin/kendaraan/1/ubah
        Route::resourceVerbs(['create' => 'buat', 'edit' => 'ubah']);

        // Produksi wajib HTTPS.
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        // Notifikasi di bilah atas dasbor admin.
        View::composer('layouts.admin', function ($view) {
            $user = auth()->user();
            if (! $user) {
                return;
            }
            $view->with('navLatestId', (int) (AppNotification::where('user_id', $user->id)->max('id') ?? 0));
            $view->with('navUnread', AppNotification::where('user_id', $user->id)->unread()->count());
            $view->with('navTripAlerts', \App\Models\TripAlert::query()->unresolved()->count());
            $view->with('navNotifications', AppNotification::where('user_id', $user->id)->latest('id')->limit(6)->get());
        });

        // Aplikasi web teknisi: notifikasi belum dibaca + peminjaman yang sedang berjalan (untuk pelacak lokasi).
        View::composer('layouts.portal', function ($view) {
            $user = auth()->user();
            if (! $user) {
                return;
            }
            $view->with('navLatestId', (int) (AppNotification::where('user_id', $user->id)->max('id') ?? 0));
            $view->with('navUnread', AppNotification::where('user_id', $user->id)->unread()->count());
            $view->with('navInUse', \App\Models\Booking::query()->where('user_id', $user->id)->where('status', \App\Enums\BookingStatus::InUse->value)->orderBy('id')->first());
        });
    }
}
