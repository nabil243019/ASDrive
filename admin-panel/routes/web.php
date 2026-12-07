<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BookingController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DeliveryController;
use App\Http\Controllers\Admin\GeoSettingController;
use App\Http\Controllers\Admin\IntegrationController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\PlannedRouteController;
use App\Http\Controllers\Admin\PushController;
use App\Http\Controllers\Admin\PasswordResetController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ReturnQrController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\TrackController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VehicleController;
use App\Http\Controllers\Api\BookingController as ApiBookingController;
use App\Http\Controllers\Api\DestinationController as ApiDestinationController;
use App\Http\Controllers\Api\GeoController as ApiGeoController;
use App\Http\Controllers\Api\InspectionController as ApiInspectionController;
use App\Http\Controllers\Api\NotificationController as ApiNotificationController;
use App\Http\Controllers\Api\PhotoController;
use App\Http\Controllers\Api\TripLocationController as ApiTripLocationController;
use App\Http\Controllers\Api\VehicleController as ApiVehicleController;
use App\Http\Controllers\Portal\PortalBookingController;
use App\Http\Controllers\Portal\PortalController;
use App\Http\Controllers\Portal\PortalPushController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Dasbor administrator ASDrive (Blade) - antarmuka berbahasa Indonesia
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    // Admin dan teknisi dapat masuk bersamaan (guard terpisah); beranda mengikuti login yang ada.
    if (\Illuminate\Support\Facades\Auth::guard('web')->check()) {
        return redirect()->route('admin.dashboard');
    }

    return redirect()->route(\Illuminate\Support\Facades\Auth::guard('portal')->check() ? 'app.home' : 'login');
});

// Halaman masuk tidak diblokir middleware "guest": satu browser boleh memegang login admin DAN teknisi.
Route::get('/masuk', [AuthController::class, 'showLogin'])->name('login');
Route::post('/masuk', [AuthController::class, 'login'])->middleware('throttle:masuk')->name('login.attempt');

// Lupa / atur ulang kata sandi (admin dan teknisi memakai halaman web yang sama).
Route::get('/lupa-sandi', [PasswordResetController::class, 'request'])->name('password.request');
Route::post('/lupa-sandi', [PasswordResetController::class, 'send'])->middleware('throttle:5,1,web-lupa-sandi')->name('password.email');
Route::get('/atur-ulang-sandi/{token}', [PasswordResetController::class, 'form'])->name('password.reset');
Route::post('/atur-ulang-sandi', [PasswordResetController::class, 'update'])->middleware('throttle:10,1,web-atur-ulang-sandi')->name('password.update');

Route::post('/keluar', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Proksi peta untuk halaman admin (pencarian tujuan di formulir peminjaman admin)
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('geo/search', [ApiGeoController::class, 'search'])->middleware('throttle:60,1,admin-web-geo-search');
    Route::get('geo/reverse', [ApiGeoController::class, 'reverse'])->middleware('throttle:60,1,admin-web-geo-reverse');
    Route::post('geo/route', [ApiGeoController::class, 'route'])->middleware('throttle:60,1,admin-web-geo-route');
});

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');

    // Kendaraan
    Route::resource('kendaraan', VehicleController::class)
        ->only(['index', 'create', 'store', 'edit', 'update'])
        ->parameters(['kendaraan' => 'vehicle'])
        ->names('vehicles');
    Route::post('kendaraan/{vehicle}/status', [VehicleController::class, 'toggle'])->name('vehicles.toggle');

    // Peminjaman
    Route::get('peminjaman/kalender', [BookingController::class, 'calendar'])->name('bookings.calendar');
    Route::get('peminjaman/kalender/data', [BookingController::class, 'calendarData'])->name('bookings.calendar.data');
    Route::get('peminjaman', [BookingController::class, 'index'])->name('bookings.index');
    Route::get('peminjaman/buat', [BookingController::class, 'create'])->name('bookings.create');
    Route::post('peminjaman', [BookingController::class, 'store'])->name('bookings.store');
    Route::get('peminjaman/{booking}', [BookingController::class, 'show'])->name('bookings.show');
    Route::post('peminjaman/{booking}/setujui', [BookingController::class, 'approve'])->name('bookings.approve');
    Route::post('peminjaman/{booking}/tolak', [BookingController::class, 'reject'])->name('bookings.reject');
    Route::get('notifikasi/baru', [PushController::class, 'poll'])->name('notifications.poll');
    Route::get('push/kunci', [PushController::class, 'key'])->name('push.key');
    Route::post('push/langganan', [PushController::class, 'subscribe'])->name('push.subscribe');
    Route::delete('push/langganan', [PushController::class, 'unsubscribe'])->name('push.unsubscribe');
    Route::post('push/tes', [PushController::class, 'test'])->middleware('throttle:6,1,web-push-tes')->name('push.test');
    Route::post('peminjaman/{booking}/batalkan', [BookingController::class, 'cancel'])->name('bookings.cancel');
    Route::post('peminjaman/{booking}/ganti-kendaraan', [BookingController::class, 'changeVehicle'])->name('bookings.change-vehicle');
    Route::post('peminjaman/{booking}/jadwal', [BookingController::class, 'reschedule'])->name('bookings.reschedule');
    Route::post('peminjaman/{booking}/verifikasi-pengambilan', [BookingController::class, 'verifyCheckout'])->name('bookings.verify-checkout');
    Route::post('peminjaman/{booking}/verifikasi-pengembalian', [BookingController::class, 'verifyCheckin'])->name('bookings.verify-checkin');
    Route::post('peminjaman/{booking}/koreksi-odometer', [BookingController::class, 'correctOdometer'])->name('bookings.correct-odometer');

    // QR pengembalian di pos satpam (dicetak admin)
    Route::get('qr-pengembalian', [ReturnQrController::class, 'show'])->name('return-qr.show');
    Route::post('qr-pengembalian/buat-ulang', [ReturnQrController::class, 'regenerate'])->name('return-qr.regenerate');

    // Lacak Kendaraan: pemantauan live lewat ponsel peminjam
    Route::get('lacak-kendaraan', [TrackController::class, 'index'])->name('track.index');
    Route::get('lacak-kendaraan/data', [TrackController::class, 'data'])->name('track.data');
    Route::get('lacak-kendaraan/riwayat', [TrackController::class, 'history'])->name('track.history');
    Route::get('lacak-kendaraan/{booking}/jejak', [TrackController::class, 'trail'])->name('track.trail');
    Route::post('lacak-kendaraan/{booking}/peringatkan', [TrackController::class, 'ping'])->middleware('throttle:20,1,web-lacak-kendaraan-booking-peringatkan')->name('track.ping');
    Route::post('lacak-kendaraan/{booking}/akhiri', [TrackController::class, 'end'])->name('track.end');
    Route::post('lacak-kendaraan/peringatan/{alert}', [TrackController::class, 'alert'])->name('track.alert');

    // Rute rencana per peminjaman
    Route::get('peminjaman/{booking}/rute', [PlannedRouteController::class, 'edit'])->name('routes.edit');
    Route::post('peminjaman/{booking}/rute', [PlannedRouteController::class, 'save'])->name('routes.save');
    Route::delete('peminjaman/{booking}/rute', [PlannedRouteController::class, 'destroy'])->name('routes.destroy');

    // Laporan
    Route::get('laporan', [ReportController::class, 'index'])->name('reports.index');
    Route::get('laporan/ekspor', [ReportController::class, 'export'])->name('reports.export');

    // Pengguna
    Route::resource('pengguna', UserController::class)
        ->only(['index', 'create', 'store', 'edit', 'update'])
        ->parameters(['pengguna' => 'user'])
        ->names('users');
    Route::post('pengguna/{user}/status', [UserController::class, 'toggle'])->name('users.toggle');

    // Administrasi
    Route::get('catatan-log', [AuditLogController::class, 'index'])->name('audit.index');
    Route::get('pengaturan', [SettingController::class, 'edit'])->name('settings.edit');
    Route::post('pengaturan', [SettingController::class, 'update'])->name('settings.update');
    Route::get('pengaturan/peta', [GeoSettingController::class, 'edit'])->name('settings.geo');
    Route::post('pengaturan/peta', [GeoSettingController::class, 'update'])->name('settings.geo.update');
    Route::post('pengaturan/peta/tes', [GeoSettingController::class, 'test'])->middleware('throttle:6,1,web-pengaturan-peta-tes')->name('settings.geo.test');

    // Notifikasi
    Route::get('notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifikasi/baca-semua', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::post('notifikasi/{notification}/baca', [NotificationController::class, 'markRead'])->name('notifications.read');

    // Riwayat pengiriman notifikasi & status integrasi
    Route::get('riwayat-notifikasi', [DeliveryController::class, 'index'])->name('deliveries.index');
    Route::post('riwayat-notifikasi/{delivery}/ulang', [DeliveryController::class, 'retry'])->name('deliveries.retry');
    Route::get('status-integrasi', [IntegrationController::class, 'index'])->name('integrations.index');

    // Foto bukti (privat) - memakai otorisasi yang sama dengan API
    Route::get('foto/{photo}', [PhotoController::class, 'show'])->name('photos.show');
});


/*
|--------------------------------------------------------------------------
| Aplikasi web ASDrive untuk teknisi/karyawan (responsif: HP, tablet, laptop)
|--------------------------------------------------------------------------
| Halaman (Blade) di /app, dan "jembatan" JSON di /app/api yang memakai pengendali API yang SAMA dengan
| /api (satu logika bisnis), tetapi dengan login sesi + CSRF alih-alih token Bearer.
*/
Route::middleware(['auth', 'auth.session', 'role:technician'])->prefix('app')->name('app.')->group(function () {
    Route::post('keluar', [AuthController::class, 'logout'])->name('logout');
    Route::get('/', [PortalController::class, 'home'])->name('home');
    Route::get('kendaraan', [PortalController::class, 'vehicles'])->name('vehicles');
    Route::get('kendaraan/{vehicle}', [PortalController::class, 'vehicle'])->whereNumber('vehicle')->name('vehicles.show');
    Route::get('notifikasi', [PortalController::class, 'notifications'])->name('notifications');
    Route::get('profil', [PortalController::class, 'profile'])->name('profile');
    Route::post('profil', [PortalController::class, 'updateProfile'])->name('profile.update');
    Route::post('profil/sandi', [PortalController::class, 'changePassword'])->middleware('throttle:6,1,web-profil-sandi')->name('profile.password');

    Route::get('pinjam', [PortalBookingController::class, 'create'])->name('bookings.create');
    Route::get('peminjaman', [PortalBookingController::class, 'index'])->name('bookings.index');
    Route::get('peminjaman/{booking}', [PortalBookingController::class, 'show'])->whereNumber('booking')->name('bookings.show');
    Route::get('peminjaman/{booking}/ambil', [PortalBookingController::class, 'checkout'])->whereNumber('booking')->name('bookings.checkout');
    Route::get('peminjaman/{booking}/kembali', [PortalBookingController::class, 'checkin'])->whereNumber('booking')->name('bookings.checkin');
    Route::get('peminjaman/{booking}/ganti-tujuan', [PortalBookingController::class, 'destination'])->whereNumber('booking')->name('bookings.destination');

    Route::get('foto/{photo}', [PhotoController::class, 'show'])->name('photos.show');

    // Notifikasi peramban (Web Push) untuk teknisi
    Route::get('push/kunci', [PortalPushController::class, 'key'])->name('push.key');
    Route::post('push/langganan', [PortalPushController::class, 'subscribe'])->name('push.subscribe');
    Route::delete('push/langganan', [PortalPushController::class, 'unsubscribe'])->name('push.unsubscribe');
    Route::get('notifikasi/baru', [PortalPushController::class, 'poll'])->name('notifications.poll');

    // Jembatan JSON (pengendali API yang sama, otorisasi tetap di Policy)
    Route::prefix('api')->name('api.')->group(function () {
        Route::get('vehicles/overview', [ApiVehicleController::class, 'overview'])->name('vehicles.overview');
        Route::get('office', [ApiGeoController::class, 'office'])->name('office');
        Route::get('geo/search', [ApiGeoController::class, 'search'])->middleware('throttle:60,1,app-web-geo-search');
        Route::get('geo/reverse', [ApiGeoController::class, 'reverse'])->middleware('throttle:60,1,app-web-geo-reverse');
        Route::post('geo/route', [ApiGeoController::class, 'route'])->middleware('throttle:60,1,app-web-geo-route');

        Route::post('bookings', [ApiBookingController::class, 'store'])->middleware('throttle:30,1,app-web-bookings')->name('bookings.store');
        Route::post('bookings/{booking}/cancel', [ApiBookingController::class, 'cancel'])->name('bookings.cancel');
        Route::post('bookings/{booking}/checkout', [ApiInspectionController::class, 'checkout'])->middleware('throttle:20,1,app-web-bookings-booking-checkout')->name('bookings.checkout');
        Route::post('bookings/{booking}/checkin', [ApiInspectionController::class, 'checkin'])->middleware('throttle:20,1,app-web-bookings-booking-checkin')->name('bookings.checkin');
        Route::post('bookings/{booking}/destination', [ApiDestinationController::class, 'change'])->middleware('throttle:30,1,app-web-bookings-booking-destination')->name('bookings.destination');

        Route::get('destinations/frequent', [ApiDestinationController::class, 'frequent'])->name('destinations.frequent');
        Route::delete('destinations/frequent/{id}', [ApiDestinationController::class, 'forget'])->whereNumber('id')->name('destinations.forget');

        Route::post('bookings/{booking}/locations', [ApiTripLocationController::class, 'store'])->middleware('throttle:120,1,app-web-bookings-booking-locations')->name('tracking.locations');
        Route::get('bookings/{booking}/tracking', [ApiTripLocationController::class, 'show'])->middleware('throttle:120,1,app-web-bookings-booking-tracking')->name('tracking.show');
        Route::post('bookings/{booking}/tracking/start', [ApiTripLocationController::class, 'start'])->middleware('throttle:30,1,app-web-bookings-booking-tracking-start')->name('tracking.start');
        Route::post('bookings/{booking}/tracking/events', [ApiTripLocationController::class, 'event'])->middleware('throttle:60,1,app-web-bookings-booking-tracking-events')->name('tracking.events');

        Route::post('notifications/read-all', [ApiNotificationController::class, 'markAllRead'])->name('notifications.read-all');
        Route::post('notifications/{notification}/read', [ApiNotificationController::class, 'markRead'])->name('notifications.read');
    });
});