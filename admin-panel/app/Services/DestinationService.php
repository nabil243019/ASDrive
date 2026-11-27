<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Exceptions\BookingException;
use App\Models\Booking;
use App\Models\BookingDestinationChange;
use App\Models\FrequentDestination;
use App\Models\User;
use App\Services\Tracking\TripTrackingService;
use App\Support\Geo\Geo;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Tujuan yang sering dipakai (per pengguna) dan penggantian tujuan di tengah peminjaman.
 */
class DestinationService
{
    public function __construct(
        private AuditLogger $audit,
        private NotificationService $notifications,
        private GeoService $geo,
        private TripTrackingService $tracking,
    ) {}

    /* ---------------- tujuan sering ---------------- */

    /** Mencatat satu pemakaian tujuan. Gagal mencatat tidak boleh mengganggu proses utama. */
    public function remember(User $user, string $name, ?float $lat, ?float $lng): void
    {
        $name = trim($name);
        if ($name === '' || $lat === null || $lng === null || ! Geo::isValidCoordinate($lat, $lng)) {
            return;
        }

        try {
            $key = FrequentDestination::keyFor($lat, $lng);
            $row = FrequentDestination::query()->where('user_id', $user->id)->where('place_key', $key)->first();

            if ($row) {
                $row->update(['name' => mb_substr($name, 0, 200), 'lat' => $lat, 'lng' => $lng, 'use_count' => $row->use_count + 1, 'last_used_at' => now()]);

                return;
            }

            FrequentDestination::create([
                'user_id' => $user->id, 'name' => mb_substr($name, 0, 200), 'lat' => $lat, 'lng' => $lng,
                'place_key' => $key, 'use_count' => 1, 'last_used_at' => now(),
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }

    /** @return \Illuminate\Support\Collection<int, FrequentDestination> */
    public function frequent(User $user, int $limit = 8)
    {
        return FrequentDestination::query()->where('user_id', $user->id)
            ->orderByDesc('use_count')->orderByDesc('last_used_at')->orderByDesc('id')
            ->limit(max(1, min(30, $limit)))->get();
    }

    public function forget(User $user, int $id): bool
    {
        return FrequentDestination::query()->where('user_id', $user->id)->whereKey($id)->delete() > 0;
    }

    /* ---------------- ganti tujuan ---------------- */

    /**
     * Peminjam mengganti tujuan saat peminjaman berjalan. Titik awal = posisi GPS saat ini
     * (dari ponsel; bila tidak dikirim, memakai titik lokasi terakhir yang diterima server).
     *
     * @param  array{destination: string, dest_lat: float|string, dest_lng: float|string, reason?: ?string, start_lat?: float|string|null, start_lng?: float|string|null}  $data
     */
    public function change(Booking $booking, User $actor, array $data): BookingDestinationChange
    {
        $newLat = (float) $data['dest_lat'];
        $newLng = (float) $data['dest_lng'];
        $name = trim((string) $data['destination']);
        $reason = isset($data['reason']) ? trim((string) $data['reason']) : null;
        $reason = $reason === '' ? null : $reason;

        if (! Geo::isValidCoordinate($newLat, $newLng) || $name === '') {
            throw new BookingException('Tujuan baru tidak valid. Pilih lokasi dari hasil pencarian atau peta.');
        }

        // Titik awal otomatis dari GPS.
        $startLat = isset($data['start_lat']) ? (float) $data['start_lat'] : null;
        $startLng = isset($data['start_lng']) ? (float) $data['start_lng'] : null;
        if ($startLat === null || $startLng === null || ! Geo::isValidCoordinate($startLat, $startLng)) {
            $track = $booking->track()->first();
            $startLat = $track?->last_lat;
            $startLng = $track?->last_lng;
        }
        if ($startLat === null || $startLng === null) {
            throw new BookingException('Posisi Anda belum terbaca. Nyalakan lokasi (GPS) di ponsel, tunggu sebentar, lalu coba lagi.', 'location_unavailable', 422);
        }

        // Layanan peta dipanggil di luar transaksi (jaringan lambat tidak boleh menahan kunci).
        $fromPlace = null;
        try {
            $fromPlace = mb_substr((string) ($this->geo->reverse($startLat, $startLng)['name'] ?? ''), 0, 200) ?: null;
        } catch (Throwable) {
        }
        $distance = null;
        try {
            $distance = $this->geo->route($startLat, $startLng, $newLat, $newLng)['distance_km'] ?? null;
        } catch (Throwable) {
        }

        $change = DB::transaction(function () use ($booking, $actor, $name, $newLat, $newLng, $reason, $startLat, $startLng, $fromPlace, $distance) {
            $b = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($b->user_id !== $actor->id) {
                throw new BookingException('Hanya peminjam yang dapat mengganti tujuan peminjamannya.', 'forbidden', 403);
            }
            if ($b->status !== BookingStatus::InUse) {
                throw BookingException::invalidState('Tujuan hanya dapat diganti saat kendaraan sedang digunakan.');
            }

            $row = BookingDestinationChange::create([
                'booking_id' => $b->id, 'user_id' => $actor->id,
                'from_place' => $fromPlace ?? 'Posisi GPS peminjam', 'from_lat' => $startLat, 'from_lng' => $startLng,
                'previous_destination' => $b->destination, 'previous_lat' => $b->dest_lat, 'previous_lng' => $b->dest_lng,
                'new_destination' => $name, 'new_lat' => $newLat, 'new_lng' => $newLng,
                'reason' => $reason !== null ? mb_substr($reason, 0, 255) : null,
                'route_distance_km' => $distance,
            ]);

            $old = ['destination' => $b->destination, 'dest_lat' => $b->dest_lat, 'dest_lng' => $b->dest_lng];
            $b->destination = $name;
            $b->dest_lat = $newLat;
            $b->dest_lng = $newLng;
            $b->save();

            $this->tracking->retarget($b);

            BookingStatusHistoryWriter::note($b, $actor, "Tujuan diganti dari \"{$row->previous_destination}\" ke \"{$name}\"".($reason ? ". Alasan: {$reason}" : '.'));
            $this->audit->log('booking.destination_changed', $b, $old, ['destination' => $name, 'dest_lat' => $newLat, 'dest_lng' => $newLng, 'reason' => $reason], $actor);

            $plate = $b->plate_snapshot;
            $this->notifications->notifyAdmins(
                'trip_destination_changed', "Tujuan diganti: {$plate}",
                "{$actor->name} mengganti tujuan dari {$row->previous_destination} ke {$name}".($reason ? " (alasan: {$reason})" : '').'.',
                ['booking_id' => $b->id, 'vehicle_id' => $b->vehicle_id],
            );

            return $row;
        });

        $this->remember($actor, $name, $newLat, $newLng);

        return $change;
    }
}
