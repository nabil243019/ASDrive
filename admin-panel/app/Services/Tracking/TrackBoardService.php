<?php

namespace App\Services\Tracking;

use App\Models\Booking;
use App\Models\TripAlert;
use App\Models\TripLocation;
use App\Models\TripTrack;
use App\Support\Settings;
use Illuminate\Support\Carbon;

/** Data untuk halaman Lacak Kendaraan (peta live, daftar perjalanan, peringatan). */
class TrackBoardService
{
    /**
     * @return array<string, mixed>
     */
    public function board(?int $focusBookingId = null): array
    {
        $tracks = TripTrack::query()->live()->with(['booking.user', 'booking.vehicle'])->get();

        $extra = TripTrack::query()->whereNotIn('state', TripTrack::LIVE_STATES)
            ->where(fn ($q) => $q->where('ended_at', '>=', now()->startOfDay())->when($focusBookingId, fn ($w) => $w->orWhere('booking_id', $focusBookingId)))
            ->with(['booking.user', 'booking.vehicle'])->orderByDesc('ended_at')->limit(30)->get();

        $alerts = TripAlert::query()->unresolved()->with(['booking.user', 'vehicle'])
            ->orderByRaw("case severity when 'critical' then 0 when 'warning' then 1 else 2 end")->orderByDesc('started_at')->limit(50)->get();
        $byBooking = $alerts->groupBy('booking_id');

        $rows = $tracks->concat($extra)->map(fn (TripTrack $t) => $this->row($t, $byBooking->get($t->booking_id, collect())))->values();

        $live = $rows->where('live', true);

        return [
            'generated_at' => now()->translatedFormat('H:i:s').' WIB',
            'counts' => [
                'live' => $live->count(),
                'moving' => $live->where('state.key', 'moving')->count(),
                'problem' => $live->whereIn('state.key', ['location_off', 'signal_lost', 'waiting'])->count(),
                'alerts' => $alerts->count(),
                'critical' => $alerts->where('severity', 'critical')->count(),
                'arrived_today' => $extra->where('state', 'arrived')->count(),
            ],
            'tracks' => $rows,
            'alerts' => $alerts->map(fn (TripAlert $a) => $this->alertRow($a))->values(),
            'office' => Settings::office(),
        ];
    }

    /** @return array<string, mixed> */
    private function row(TripTrack $t, $alerts): array
    {
        $b = $t->booking;
        $u = $b->user;
        $disp = $t->display();
        $age = $t->last_seen_at ? (int) $t->last_seen_at->diffInSeconds(now()) : null;

        return [
            'track_id' => $t->id, 'booking_id' => $b->id,
            'live' => $t->isLive(),
            'booking_url' => route('admin.bookings.show', $b),
            'driver' => ['id' => $u?->id, 'name' => $u?->name, 'phone' => $u?->phone, 'tel' => $u?->phone ? 'tel:'.preg_replace('/[^0-9+]/', '', $u->phone) : null],
            'vehicle' => ['name' => $b->vehicle_name_snapshot, 'plate' => $b->plate_snapshot],
            'destination' => $b->destination, 'start_location' => $b->start_location,
            'dest' => $b->dest_lat !== null ? ['lat' => $b->dest_lat, 'lng' => $b->dest_lng] : null,
            'start' => $b->start_lat !== null ? ['lat' => $b->start_lat, 'lng' => $b->start_lng] : null,
            'pickup_date' => $b->pickup_date?->translatedFormat('j M Y'),
            'state' => ['key' => $t->displayKey(), 'raw' => $t->state, 'label' => $disp['label'], 'color' => $disp['color']],
            'speed_kph' => $t->last_speed_kph !== null ? (int) round($t->last_speed_kph) : null,
            'position' => $t->last_lat !== null ? [
                'lat' => $t->last_lat, 'lng' => $t->last_lng, 'accuracy_m' => $t->last_accuracy_m,
                'age_s' => $age, 'ago' => $t->last_seen_at?->diffForHumans(),
                'at' => $t->last_point_at?->format('H:i:s'),
            ] : null,
            'distance_to_dest_m' => $t->distance_to_dest_m,
            'distance_text' => $this->distance($t->distance_to_dest_m),
            'location_off_for' => $t->location_off_since ? $t->location_off_since->diffForHumans(null, true) : null,
            'started_at' => $t->started_at?->format('H:i'), 'ended_at' => $t->ended_at?->format('H:i'),
            'alerts' => $alerts->map(fn ($a) => ['id' => $a->id, 'type' => $a->type, 'label' => $a->typeLabel(), 'severity' => $a->severity])->values(),
        ];
    }

    /** @return array<string, mixed> */
    public function alertRow(TripAlert $a): array
    {
        $u = $a->booking?->user;

        return [
            'id' => $a->id, 'type' => $a->type, 'label' => $a->typeLabel(), 'severity' => $a->severity,
            'status' => $a->status, 'status_label' => $a->statusLabel(),
            'booking_id' => $a->booking_id,
            'title' => $a->events()->first()?->note,
            'started' => $a->started_at->format('H:i'), 'since' => $a->started_at->diffForHumans(null, true),
            'driver' => $u?->name, 'phone' => $u?->phone, 'tel' => $u?->phone ? 'tel:'.preg_replace('/[^0-9+]/', '', $u->phone) : null,
            'plate' => $a->booking?->plate_snapshot, 'vehicle' => $a->booking?->vehicle_name_snapshot,
            'phone_alarm_count' => $a->phone_alarm_count,
            'driver_ack' => $a->driver_ack_at ? $a->driver_ack_at->format('H:i') : null,
            'lat' => $a->latitude, 'lng' => $a->longitude,
        ];
    }

    /** @return array<string, mixed> */
    public function trail(Booking $booking): array
    {
        $q = TripLocation::query()->where('booking_id', $booking->id)->orderBy('recorded_at');
        $total = (clone $q)->count();
        $limit = 2500;
        $stride = max(1, (int) ceil($total / $limit));

        $points = [];
        $i = 0;
        foreach ($q->cursor() as $r) {
            if ($i % $stride === 0) {
                $points[] = ['lat' => $r->latitude, 'lng' => $r->longitude, 'speed' => $r->speed_kph !== null ? (int) round($r->speed_kph) : null, 'at' => $r->recorded_at->format('H:i:s')];
            }
            $i++;
        }

        return [
            'points' => $points, 'total' => $total, 'sampled' => $stride > 1,
            'route_polyline' => $booking->route_polyline,
            'dest' => $booking->dest_lat !== null ? ['lat' => $booking->dest_lat, 'lng' => $booking->dest_lng, 'name' => $booking->destination] : null,
            'start' => $booking->start_lat !== null ? ['lat' => $booking->start_lat, 'lng' => $booking->start_lng, 'name' => $booking->start_location] : null,
        ];
    }

    private function distance(?int $m): ?string
    {
        if ($m === null) {
            return null;
        }

        return $m >= 1000 ? number_format($m / 1000, 1, ',', '.').' km' : $m.' m';
    }

    /** Ringkasan untuk dasbor. @return array{live: int, alerts: int, critical: int} */
    public function summary(): array
    {
        return [
            'live' => TripTrack::query()->live()->count(),
            'alerts' => TripAlert::query()->unresolved()->count(),
            'critical' => TripAlert::query()->unresolved()->where('severity', 'critical')->count(),
        ];
    }
}
