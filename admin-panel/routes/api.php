<?php

use App\Http\Controllers\Api\Admin\DashboardController;
use App\Http\Controllers\Api\Admin\TrackingController;
use App\Http\Controllers\Api\Admin\ReportController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\DestinationController;
use App\Http\Controllers\Api\GeoController;
use App\Http\Controllers\Api\DeviceController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\WhatsAppWebhookController;
use App\Http\Controllers\Api\InspectionController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\PhotoController;
use App\Http\Controllers\Api\TripLocationController;
use App\Http\Controllers\Api\VehicleController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API ASDrive (awalan /api)
|--------------------------------------------------------------------------
| Autentikasi memakai token Bearer (Laravel Sanctum).
*/

Route::prefix('auth')->group(function () {
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1,api-login')->name('api.auth.login');

    Route::get('config', [AuthController::class, 'config']);
    Route::post('forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:5,1,api-forgot-password')->name('api.auth.forgot');
    Route::post('reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:10,1,api-reset-password')->name('api.auth.reset');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
    });
});

// Webhook WhatsApp (verifikasi + status pesan). Dilindungi tanda tangan HMAC.
Route::get('webhooks/whatsapp', [WhatsAppWebhookController::class, 'verify']);
Route::post('webhooks/whatsapp', [WhatsAppWebhookController::class, 'receive'])->middleware('throttle:120,1,api-webhooks-whatsapp');

Route::middleware(['auth:sanctum', 'role:admin,technician'])->group(function () {
    // Kendaraan
    Route::get('vehicles', [VehicleController::class, 'index']);
    Route::get('vehicles/overview', [VehicleController::class, 'overview']);
    Route::get('vehicles/{vehicle}', [VehicleController::class, 'show']);

    // Peta: pencarian tempat, alamat dari koordinat, rute (proksi server)
    Route::get('office', [GeoController::class, 'office']);
    Route::get('geo/search', [GeoController::class, 'search'])->middleware('throttle:60,1,api-geo-search');
    Route::get('geo/reverse', [GeoController::class, 'reverse'])->middleware('throttle:60,1,api-geo-reverse');
    Route::post('geo/route', [GeoController::class, 'route'])->middleware('throttle:60,1,api-geo-route');

    // Peminjaman
    Route::get('bookings', [BookingController::class, 'index']);
    Route::post('bookings', [BookingController::class, 'store'])->middleware('throttle:30,1,api-bookings');
    Route::get('bookings/{booking}', [BookingController::class, 'show']);
    Route::post('bookings/{booking}/cancel', [BookingController::class, 'cancel']);
    Route::post('bookings/{booking}/checkout', [InspectionController::class, 'checkout'])->middleware('throttle:20,1,api-bookings-booking-checkout');
    Route::post('bookings/{booking}/checkin', [InspectionController::class, 'checkin'])->middleware('throttle:20,1,api-bookings-booking-checkin');
    Route::post('bookings/{booking}/destination', [DestinationController::class, 'change'])->middleware('throttle:30,1,api-bookings-booking-destination');

    // Tujuan yang sering dipakai (per pengguna)
    Route::get('destinations/frequent', [DestinationController::class, 'frequent']);
    Route::delete('destinations/frequent/{id}', [DestinationController::class, 'forget'])->whereNumber('id');

    // Pelacakan perjalanan lewat ponsel peminjam (hanya saat peminjaman berjalan)
    Route::post('bookings/{booking}/locations', [TripLocationController::class, 'store'])->middleware('throttle:120,1,api-bookings-booking-locations');
    Route::get('bookings/{booking}/tracking', [TripLocationController::class, 'show'])->middleware('throttle:120,1,api-bookings-booking-tracking');
    Route::post('bookings/{booking}/tracking/start', [TripLocationController::class, 'start'])->middleware('throttle:30,1,api-bookings-booking-tracking-start');
    Route::post('bookings/{booking}/tracking/events', [TripLocationController::class, 'event'])->middleware('throttle:60,1,api-bookings-booking-tracking-events');

    // Foto privat (otorisasi per pesanan)
    Route::get('photos/{photo}', [PhotoController::class, 'show'])->name('api.photos.show');

    // Profil, preferensi notifikasi & token perangkat push
    Route::get('profile', [ProfileController::class, 'show']);
    Route::put('profile', [ProfileController::class, 'update'])->middleware('throttle:30,1,api-profile');
    Route::post('profile/password', [ProfileController::class, 'changePassword'])->middleware('throttle:6,1,api-profile-password');
    Route::post('devices', [DeviceController::class, 'store'])->middleware('throttle:30,1,api-devices');
    Route::delete('devices', [DeviceController::class, 'destroy']);

    // Notifikasi dalam aplikasi
    Route::get('notifications', [NotificationController::class, 'index']);
    Route::post('notifications/read-all', [NotificationController::class, 'markAllRead']);
    Route::post('notifications/{notification}/read', [NotificationController::class, 'markRead']);
});

// Khusus administrator
Route::middleware(['auth:sanctum', 'role:admin'])->group(function () {
    Route::post('bookings/{booking}/approve', [BookingController::class, 'approve']);
    Route::post('bookings/{booking}/reject', [BookingController::class, 'reject']);

    Route::prefix('admin')->group(function () {
        Route::get('dashboard', DashboardController::class);
        Route::get('tracking', [TrackingController::class, 'index']);
        Route::get('tracking/{booking}/trail', [TrackingController::class, 'trail']);
        Route::get('reports', ReportController::class);
    });
});
