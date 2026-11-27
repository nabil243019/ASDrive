<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\PlannedRoute;
use App\Models\TripAlert;
use App\Models\TripLocation;
use App\Models\VehiclePhoto;
use App\Support\Settings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Retensi riwayat peminjaman (revisi 21 Nov 2026): setelah N hari (bawaan 7) sejak peminjaman berakhir,
 * DETAIL dihapus — foto odometer, jejak lokasi, peringatan perjalanan, rute rencana, polyline —
 * sedangkan RINGKASAN tetap (siapa, kendaraan, tanggal, tujuan, status, angka odometer, hasil verifikasi QR),
 * sehingga laporan Excel dan riwayat admin tidak kosong.
 */
class RetentionService
{
    public function __construct(private AuditLogger $audit) {}

    /** @return array{bookings: int, photos: int, locations: int, alerts: int} */
    public function purgeBookingDetails(bool $dry = false): array
    {
        $out = ['bookings' => 0, 'photos' => 0, 'locations' => 0, 'alerts' => 0];
        $days = Settings::int('retention.detail_days');
        if ($days <= 0) {
            return $out;
        }

        $disk = Storage::disk(config('asdrive.uploads.disk'));

        Booking::query()
            ->whereIn('status', BookingStatus::finishedValues())
            ->whereNull('detail_purged_at')
            ->whereNotNull('finished_at')
            ->where('finished_at', '<', now()->subDays($days))
            ->orderBy('id')
            ->chunkById(100, function ($bookings) use (&$out, $dry, $disk) {
                foreach ($bookings as $b) {
                    $photos = VehiclePhoto::query()->where('booking_id', $b->id)->get();
                    $locations = TripLocation::query()->where('booking_id', $b->id)->count();
                    $alerts = TripAlert::query()->where('booking_id', $b->id)->count();

                    $out['bookings']++;
                    $out['photos'] += $photos->count();
                    $out['locations'] += $locations;
                    $out['alerts'] += $alerts;

                    if ($dry) {
                        continue;
                    }

                    DB::transaction(function () use ($b, $photos) {
                        VehiclePhoto::query()->where('booking_id', $b->id)->delete();
                        TripLocation::query()->where('booking_id', $b->id)->delete();
                        TripAlert::query()->where('booking_id', $b->id)->delete(); // riwayat penanganan ikut terhapus (cascade)
                        PlannedRoute::query()->where('booking_id', $b->id)->get()->each(function (PlannedRoute $r) {
                            $r->points()->delete();
                            $r->delete();
                        });
                        Booking::query()->whereKey($b->id)->update(['route_polyline' => null, 'detail_purged_at' => now()]);
                    });

                    // Berkas dihapus setelah baris basis data berhasil dihapus; kegagalan hapus berkas tidak membatalkan apa pun.
                    foreach ($photos as $p) {
                        try {
                            $disk->delete($p->path);
                        } catch (\Throwable $e) {
                            report($e);
                        }
                    }
                    try {
                        $disk->deleteDirectory("bookings/{$b->id}");
                    } catch (\Throwable $e) {
                        report($e);
                    }
                }
            });

        if (! $dry && $out['bookings'] > 0) {
            $this->audit->log('retention.purged', null, null, $out + ['retention_days' => $days], null);
        }

        return $out;
    }
}
