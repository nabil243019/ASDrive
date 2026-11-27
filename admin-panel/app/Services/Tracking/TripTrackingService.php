<?php

namespace App\Services\Tracking;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\TripAlert;
use App\Models\TripAlertEvent;
use App\Models\TripLocation;
use App\Models\TripTrack;
use App\Models\User;
use App\Services\NotificationService;
use App\Services\Tracking\Detectors\StopDetector;
use App\Services\Tracking\Detectors\TrackPoint;
use App\Support\Geo\Geo;
use App\Support\Settings;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * Pelacakan perjalanan memakai lokasi ponsel peminjam.
 *
 * Alur: kendaraan diambil -> track "waiting" -> ponsel menyalakan lokasi -> "active" (live di admin)
 *   -> (lokasi dimatikan / sinyal hilang / berhenti terlalu lama => peringatan + alarm)
 *   -> sampai tujuan => berhenti otomatis ("arrived") dan dilaporkan ke admin;
 *   atau kendaraan dikembalikan => "ended".
 */
class TripTrackingService
{
    public const MAX_BATCH = 100;

    public function __construct(private TripAlertManager $alerts, private NotificationService $notifications) {}

    public static function cfg(string $key): int
    {
        return (int) Settings::get("tracking.{$key}", (int) config("asdrive.tracking.{$key}"));
    }

    // ------------------------------------------------------------------ siklus hidup

    /** Dipanggil saat kendaraan diambil (peminjaman menjadi "sedang berjalan"). */
    public function open(Booking $booking): TripTrack
    {
        return TripTrack::query()->firstOrCreate(['booking_id' => $booking->id], [
            'user_id' => $booking->user_id, 'vehicle_id' => $booking->vehicle_id, 'state' => 'waiting', 'opened_at' => now(),
        ]);
    }

    /** Peminjam menyalakan lokasi di ponsel dan aplikasi mulai membagikan posisi. */
    public function start(Booking $booking): TripTrack
    {
        $track = $this->open($booking);
        if (! $track->isLive()) {
            return $track;
        }

        $track->update(['state' => 'active', 'started_at' => $track->started_at ?? now(), 'last_seen_at' => now(), 'location_off_since' => null]);
        $this->alerts->resolveAll($booking->id, 'Lokasi dinyalakan oleh peminjam.', ['not_started', 'location_off']);

        return $track->refresh();
    }

    /** @param  string  $reason  arrived | returned | manual */
    public function end(Booking $booking, string $reason, ?string $note = null): ?TripTrack
    {
        $track = $booking->track()->first();
        if (! $track || ! $track->isLive()) {
            return $track;
        }

        $track->update([
            'state' => $reason === 'arrived' ? 'arrived' : 'ended', 'ended_at' => now(), 'ended_reason' => $reason,
            'motion' => $reason === 'arrived' ? 'stopped' : $track->motion, 'stopped_since' => null, 'location_off_since' => null,
        ]);
        $this->alerts->resolveAll($booking->id, $note ?? match ($reason) {
            'arrived' => 'Peminjam sudah tiba di tujuan.', 'returned' => 'Kendaraan sudah dikembalikan.', default => 'Pelacakan diakhiri.',
        });

        return $track->refresh();
    }

    /**
     * Tujuan diganti di tengah perjalanan: jarak ke tujuan baru dihitung ulang dan, bila pelacakan sudah
     * berhenti karena "tiba" di tujuan lama, pelacakan dibuka lagi supaya perjalanan ke tujuan baru tetap terpantau.
     */
    public function retarget(Booking $booking): ?TripTrack
    {
        $track = $booking->track()->first();
        if (! $track) {
            return null;
        }

        if ($track->state === 'arrived') {
            $track->update(['state' => 'active', 'ended_at' => null, 'ended_reason' => null, 'has_departed' => false, 'last_seen_at' => now()]);
        }

        if ($track->last_lat !== null && $booking->dest_lat !== null && $booking->dest_lng !== null) {
            $track->update(['distance_to_dest_m' => (int) round(Geo::distanceMeters($track->last_lat, $track->last_lng, $booking->dest_lat, $booking->dest_lng))]);
        }

        return $track->refresh();
    }

    // ------------------------------------------------------------------ data lokasi dari ponsel

    /**
     * @param  array<int, array<string, mixed>>  $points  sudah tervalidasi bentuknya
     * @return array<string, mixed> respons untuk aplikasi
     */
    public function ingest(Booking $booking, array $points): array
    {
        $track = $this->open($booking);
        $now = now();
        $max = (float) self::cfg('max_accuracy_m');

        $rows = [];
        $rejected = 0;
        foreach ($points as $p) {
            $at = $this->parseTime($p['recorded_at'] ?? null);
            $lat = (float) $p['latitude'];
            $lng = (float) $p['longitude'];
            if (! $at || ! Geo::isValidCoordinate($lat, $lng) || $at->greaterThan($now->copy()->addMinutes(5)) || $at->lessThan($now->copy()->subDay())) {
                $rejected++;

                continue;
            }
            $rows[] = [
                'booking_id' => $booking->id, 'user_id' => $booking->user_id,
                'latitude' => $lat, 'longitude' => $lng,
                'accuracy_m' => $p['accuracy_m'] ?? null, 'speed_kph' => $p['speed_kph'] ?? null,
                'recorded_at' => $at->format('Y-m-d H:i:s'), 'received_at' => $now->format('Y-m-d H:i:s'),
            ];
        }

        $stored = $rows ? TripLocation::query()->insertOrIgnore($rows) : 0;

        if ($track->isLive() && $rows) {
            $this->refreshFromPoints($booking, $track, $max);
        } elseif ($track->isLive()) {
            $track->update(['last_seen_at' => $now]);
        }

        $track->refresh();
        if ($track->isLive()) {
            $this->evaluate($booking, $track);
            $track->refresh();
        }

        return [
            'accepted' => $stored, 'duplicates' => count($rows) - $stored, 'rejected' => $rejected,
            'tracking' => $this->payload($booking, $track),
            'alarms' => $this->alarmsFor($booking, $track),
        ];
    }

    /** Memperbarui posisi terakhir dari titik terbaru yang tersimpan. */
    private function refreshFromPoints(Booking $booking, TripTrack $track, float $maxAccuracy): void
    {
        $recent = TripLocation::query()->where('booking_id', $booking->id)->orderByDesc('recorded_at')->limit(2)->get();
        $last = $recent->first();
        if (! $last) {
            return;
        }

        $speed = $last->speed_kph;
        if ($speed === null && $recent->count() === 2) {
            $prev = $recent[1];
            $dt = $last->recorded_at->diffInSeconds($prev->recorded_at);
            if ($dt >= 3 && $dt <= 300) {
                $speed = round(Geo::distanceMeters($prev->latitude, $prev->longitude, $last->latitude, $last->longitude) / $dt * 3.6, 1);
            }
        }

        $update = [
            'last_lat' => $last->latitude, 'last_lng' => $last->longitude,
            'last_speed_kph' => $speed, 'last_accuracy_m' => $last->accuracy_m,
            'last_point_at' => $last->recorded_at, 'last_seen_at' => now(),
        ];
        if (in_array($track->state, ['waiting', 'location_off', 'signal_lost'], true)) {
            $update += ['state' => 'active', 'started_at' => $track->started_at ?? now(), 'location_off_since' => null];
            $this->alerts->resolveAll($booking->id, 'Lokasi kembali diterima dari ponsel peminjam.', ['not_started', 'location_off', 'signal_lost']);
        } else {
            $this->alerts->resolveAll($booking->id, 'Lokasi kembali diterima dari ponsel peminjam.', ['signal_lost']);
        }
        $track->update($update);
    }

    // ------------------------------------------------------------------ peristiwa dari aplikasi

    /**
     * @param  array<string, mixed>  $data  type: location_off | location_on | permission_denied | arrived | alarm_ack
     * @return array<string, mixed>
     */
    public function event(Booking $booking, User $user, array $data): array
    {
        $track = $this->open($booking);
        $type = $data['type'];
        $lat = isset($data['latitude']) ? (float) $data['latitude'] : null;
        $lng = isset($data['longitude']) ? (float) $data['longitude'] : null;

        if ($track->isLive()) {
            match ($type) {
                'location_off', 'permission_denied' => $this->locationOff($booking, $track, $type, $lat, $lng),
                'location_on' => $this->locationOn($booking, $track),
                'arrived' => $this->clientArrived($booking, $track, $lat, $lng),
                'alarm_ack' => $this->driverAck($booking, $user, (int) ($data['alert_id'] ?? 0), $data['note'] ?? null),
                default => null,
            };
        }

        $track->refresh();

        return ['tracking' => $this->payload($booking, $track), 'alarms' => $this->alarmsFor($booking, $track)];
    }

    private function locationOff(Booking $booking, TripTrack $track, string $reason, ?float $lat, ?float $lng): void
    {
        $track->update(['state' => 'location_off', 'location_off_since' => $track->location_off_since ?? now(), 'last_seen_at' => now()]);
        $who = $booking->user?->name ?? 'Peminjam';
        $plate = $booking->plate_snapshot ?: $booking->vehicle?->license_plate;
        $this->alerts->raise(
            'location_off', $booking, 'critical',
            "Lokasi dimatikan: {$plate}",
            "{$who} mematikan lokasi di ponselnya sebelum sampai tujuan ({$booking->destination}). Segera hubungi peminjam.",
            ['reason' => $reason === 'permission_denied' ? 'Izin lokasi dicabut' : 'Layanan lokasi dimatikan'],
            $lat ?? $track->last_lat, $lng ?? $track->last_lng,
            alarmEverySeconds: max(15, self::cfg('location_off_repeat_seconds')),
        );
    }

    private function locationOn(Booking $booking, TripTrack $track): void
    {
        if ($track->state === 'location_off') {
            $track->update(['state' => 'active', 'location_off_since' => null, 'last_seen_at' => now()]);
        }
        $this->alerts->resolveAll($booking->id, 'Lokasi dinyalakan kembali oleh peminjam.', ['location_off', 'not_started']);
    }

    /** Aplikasi melapor sudah di dekat tujuan; server memverifikasi jaraknya sebelum menghentikan pelacakan. */
    private function clientArrived(Booking $booking, TripTrack $track, ?float $lat, ?float $lng): void
    {
        if ($booking->dest_lat === null || $booking->dest_lng === null) {
            return;
        }
        $lat ??= $track->last_lat;
        $lng ??= $track->last_lng;
        if ($lat === null || $lng === null) {
            return;
        }
        $d = Geo::distanceMeters($lat, $lng, $booking->dest_lat, $booking->dest_lng);
        if ($d <= max(100, self::cfg('arrival_radius_m')) * 2) {
            $track->update(['last_lat' => $lat, 'last_lng' => $lng, 'distance_to_dest_m' => (int) round($d)]);
            $this->markArrived($booking, $track->refresh());
        }
    }

    private function driverAck(Booking $booking, User $user, int $alertId, ?string $note): void
    {
        $alert = TripAlert::query()->where('booking_id', $booking->id)->unresolved()->find($alertId);
        if (! $alert) {
            return;
        }
        if ($alert->type === 'admin_ping') {
            $alert->update(['status' => 'resolved', 'resolved_at' => now(), 'resolution' => 'driver', 'driver_ack_at' => now(), 'phone_alarm_due_at' => null]);
            TripAlertEvent::create(['trip_alert_id' => $alert->id, 'action' => 'driver_ack', 'user_id' => $user->id, 'note' => 'Peminjam membaca peringatan dari admin.']);

            return;
        }
        $until = now()->addSeconds(60);
        $alert->update([
            'driver_ack_at' => now(), 'driver_note' => $note ? mb_substr($note, 0, 255) : null,
            'snoozed_until' => $until, 'phone_alarm_due_at' => $until, 'phone_alarm_count' => 0,
        ]);
        TripAlertEvent::create(['trip_alert_id' => $alert->id, 'action' => 'driver_ack', 'user_id' => $user->id,
            'note' => 'Peminjam menekan "Saya mengerti"'.($note ? ': '.mb_substr($note, 0, 200) : '.')]);
    }

    // ------------------------------------------------------------------ aturan: tiba, berhenti

    /** Menilai kondisi terbaru (tiba, berangkat, bergerak/berhenti). Aman dipanggil berulang. */
    public function evaluate(Booking $booking, TripTrack $track): void
    {
        if ($track->state !== 'active' || $track->last_lat === null) {
            return;
        }

        $hasDest = $booking->dest_lat !== null && $booking->dest_lng !== null;
        $dist = $hasDest ? Geo::distanceMeters($track->last_lat, $track->last_lng, $booking->dest_lat, $booking->dest_lng) : null;
        $update = ['distance_to_dest_m' => $dist !== null ? (int) round($dist) : null];

        // Berangkat: sudah menjauh dari titik awal (atau dari titik pertama yang diterima).
        if (! $track->has_departed) {
            $first = TripLocation::query()->where('booking_id', $booking->id)->orderBy('recorded_at')->first();
            $origLat = $booking->start_lat ?? $first?->latitude;
            $origLng = $booking->start_lng ?? $first?->longitude;
            $moved = $origLat !== null && Geo::distanceMeters($track->last_lat, $track->last_lng, (float) $origLat, (float) $origLng) >= self::cfg('departure_distance_m');
            $fromFirst = $first && Geo::distanceMeters($track->last_lat, $track->last_lng, $first->latitude, $first->longitude) >= self::cfg('departure_distance_m');
            if ($moved || $fromFirst) {
                $update['has_departed'] = true;
                $track->has_departed = true;
            }
        }
        $track->update($update);

        if ($hasDest && $this->hasArrived($booking, $track)) {
            $this->markArrived($booking, $track->refresh());

            return;
        }

        $this->checkMotion($booking, $track->refresh());
    }

    private function hasArrived(Booking $booking, TripTrack $track): bool
    {
        $radius = max(30, self::cfg('arrival_radius_m'));
        $need = max(1, self::cfg('arrival_confirm_points'));
        $maxSpeed = (float) self::cfg('arrival_max_speed_kph');

        $recent = TripLocation::query()->where('booking_id', $booking->id)
            ->where(fn ($q) => $q->whereNull('accuracy_m')->orWhere('accuracy_m', '<=', self::cfg('max_accuracy_m')))
            ->orderByDesc('recorded_at')->limit($need)->get();
        if ($recent->count() < $need) {
            return false;
        }
        foreach ($recent as $r) {
            if (Geo::distanceMeters($r->latitude, $r->longitude, $booking->dest_lat, $booking->dest_lng) > $radius) {
                return false;
            }
        }
        $speed = $recent->first()->speed_kph;

        return $speed === null || $speed <= $maxSpeed;
    }

    public function markArrived(Booking $booking, TripTrack $track): void
    {
        if (! $track->isLive()) {
            return;
        }
        $this->end($booking, 'arrived');

        $who = $booking->user?->name ?? 'Peminjam';
        $plate = $booking->plate_snapshot ?: $booking->vehicle?->license_plate;
        $this->notifications->notifyAdmins(
            'trip_arrived', "Sudah tiba di tujuan: {$plate}",
            "{$who} sudah sampai di {$booking->destination}. Pelacakan lokasi berhenti otomatis.",
            ['booking_id' => $booking->id, 'vehicle_id' => $booking->vehicle_id],
            'triparrived:'.$booking->id,
        );
    }

    /**
     * Menentukan bergerak/berhenti hanya untuk label status di peta. Berhenti di jalan TIDAK menghasilkan
     * peringatan, bunyi, maupun notifikasi (revisi 21 Nov 2026): yang dipantau hanya lokasi mati dan tiba di tujuan.
     */
    private function checkMotion(Booking $booking, TripTrack $track): void
    {
        $window = 15 * 60;
        $points = TripLocation::query()->where('booking_id', $booking->id)
            ->where('recorded_at', '>=', now()->subSeconds($window))->orderBy('recorded_at')->limit(1500)->get()
            ->map(fn ($r) => new TrackPoint($r->latitude, $r->longitude, $r->recorded_at->timestamp, $r->speed_kph, $r->accuracy_m))->all();

        $res = StopDetector::evaluate($points, [
            'radius_m' => max(10, self::cfg('idle_radius_m')), 'stop_speed_kph' => (float) self::cfg('idle_speed_kph'),
            'max_gap_s' => max(120, self::cfg('silence_minutes') * 60 * 2), 'max_age_s' => max(60, self::cfg('silence_minutes') * 60 + 60),
            'max_accuracy_m' => (float) self::cfg('max_accuracy_m'), 'now' => now()->timestamp,
        ]);

        if ($res['status'] === 'moving') {
            $track->update(['motion' => 'moving', 'stopped_since' => null]);
        } elseif ($res['status'] === 'stopped') {
            $since = Carbon::createFromTimestamp($res['since']);
            $track->update(['motion' => 'stopped', 'stopped_since' => $track->stopped_since && $track->stopped_since->lt($since) ? $track->stopped_since : $since]);
        }
    }

    // ------------------------------------------------------------------ pemantauan terjadwal

    /** @return array<string, int> */
    public function monitor(): array
    {
        $count = ['opened' => 0, 'signal_lost' => 0, 'not_started' => 0, 'alarms' => 0, 'ignored' => 0];

        // Pastikan semua peminjaman berjalan punya track (mis. yang berjalan sebelum fitur ini ada).
        Booking::query()->where('status', BookingStatus::InUse->value)
            ->whereDoesntHave('track')->with('user')->get()
            ->each(function (Booking $b) use (&$count) {
                $this->open($b);
                $count['opened']++;
            });

        // Track milik peminjaman yang sudah tidak berjalan ditutup.
        TripTrack::query()->live()->whereHas('booking', fn ($q) => $q->where('status', '!=', BookingStatus::InUse->value))
            ->with('booking')->get()->each(fn (TripTrack $t) => $this->end($t->booking, 'returned'));

        TripTrack::query()->live()->with(['booking.user', 'booking.vehicle'])->get()->each(function (TripTrack $t) use (&$count) {
            $b = $t->booking;
            $silence = max(1, self::cfg('silence_minutes'));

            if ($t->state === 'waiting') {
                $wait = self::cfg('start_wait_minutes');
                if ($wait > 0 && $t->opened_at->lte(now()->subMinutes($wait))) {
                    $plate = $b->plate_snapshot ?: $b->vehicle?->license_plate;
                    $new = $this->alerts->raise('not_started', $b, 'warning', "Lokasi belum dinyalakan: {$plate}",
                        ($b->user?->name ?? 'Peminjam')." sudah mengambil kendaraan tetapi belum menyalakan lokasi ponsel selama {$wait} menit.",
                        [], null, null, $t->opened_at, alarmEverySeconds: 120);
                    $count['not_started'] += $new ? 1 : 0;
                }

                return;
            }

            if (in_array($t->state, ['active', 'signal_lost'], true) && $t->last_seen_at && $t->last_seen_at->lte(now()->subMinutes($silence))) {
                $plate = $b->plate_snapshot ?: $b->vehicle?->license_plate;
                $t->update(['state' => 'signal_lost']);
                $new = $this->alerts->raise('signal_lost', $b, 'warning', "Sinyal lokasi hilang: {$plate}",
                    "Tidak ada data lokasi dari ponsel ".($b->user?->name ?? 'peminjam')." sejak {$t->last_seen_at->format('H:i')} WIB. Aplikasi mungkin ditutup, ponsel mati, atau tanpa sinyal.",
                    ['last_seen_at' => $t->last_seen_at->toIso8601String()], $t->last_lat, $t->last_lng, $t->last_seen_at, alarmEverySeconds: 120);
                $count['signal_lost'] += $new ? 1 : 0;

                return;
            }

            if ($t->state === 'active') {
                $this->evaluate($b, $t);
            }
        });

        $r = $this->processAlarms();

        return $count + ['alarms' => $r['alarms'], 'ignored' => $r['ignored']];
    }

    // ------------------------------------------------------------------ alarm di ponsel peminjam

    /**
     * Menjadwalkan alarm berikutnya untuk peringatan yang jatuh tempo, mengeskalasi yang diabaikan,
     * dan mengirim push ke peminjam saat alarm pertama (cadangan bila aplikasi sedang tidak terhubung).
     *
     * @return array{alarms: int, ignored: int}
     */
    public function processAlarms(): array
    {
        $out = ['alarms' => 0, 'ignored' => 0];

        TripAlert::query()->unresolved()->whereNotNull('phone_alarm_due_at')->where('phone_alarm_due_at', '<=', now())
            ->with(['booking.user'])->get()->each(function (TripAlert $a) use (&$out) {
                $max = match ($a->type) {
                    'location_off' => self::cfg('location_off_max_repeats'),
                    default => 3,
                };
                $every = (int) ($a->details['alarm_every_s'] ?? 60);

                // Klaim atomik: hanya satu proses yang menaikkan hitungan untuk jatuh tempo yang sama.
                $claimed = TripAlert::query()->whereKey($a->id)->where('phone_alarm_due_at', $a->phone_alarm_due_at)->update([
                    'phone_alarm_count' => $a->phone_alarm_count + 1,
                    'phone_alarm_due_at' => $a->phone_alarm_count + 1 >= $max ? null : now()->addSeconds(max(15, $every)),
                    'snoozed_until' => null,
                ]);
                if (! $claimed) {
                    return;
                }
                $out['alarms']++;
                $a->refresh();
                TripAlertEvent::create(['trip_alert_id' => $a->id, 'action' => 'phone_alarm', 'note' => 'Alarm ke-'.$a->phone_alarm_count.' dikirim ke ponsel peminjam.']);

                if ($a->phone_alarm_count === 1 && $a->booking?->user) {
                    $this->notifications->notify($a->booking->user, 'trip_driver_alarm', $this->driverTitle($a), $this->driverBody($a),
                        ['booking_id' => $a->booking_id, 'trip_alert_id' => $a->id], 'tripdriver:'.$a->id);
                }

                // Alarm sudah berulang sampai batas tanpa ditanggapi: admin diberi tahu satu kali (lokasi mati sudah "kritis" sejak awal).
                if ($a->phone_alarm_count >= $max && $a->type !== 'admin_ping' && empty($a->details['ignored_notified'])) {
                    $a->update(['severity' => 'critical', 'details' => ($a->details ?? []) + ['ignored_notified' => true]]);
                    $this->notifications->notifyAdmins('trip_ignored', 'Peringatan diabaikan peminjam: '.($a->booking?->plate_snapshot ?? ''),
                        ($a->booking?->user?->name ?? 'Peminjam').' belum merespons '.$a->phone_alarm_count.' alarm. Hubungi peminjam sekarang.',
                        ['booking_id' => $a->booking_id, 'trip_alert_id' => $a->id], 'tripignored:'.$a->id);
                    $out['ignored']++;
                }
            });

        return $out;
    }

    public function driverTitle(TripAlert $a): string
    {
        return match ($a->type) {
            'location_off' => 'Nyalakan lokasi perangkat Anda',
            'signal_lost' => 'Lokasi Anda tidak terkirim',
            'not_started' => 'Nyalakan lokasi perangkat Anda',
            default => 'Pesan dari admin ASDrive',
        };
    }

    public function driverBody(TripAlert $a): string
    {
        return match ($a->type) {
            'location_off' => 'Lokasi dimatikan sebelum sampai tujuan. Nyalakan kembali agar kantor dapat memantau perjalanan Anda.',
            'signal_lost' => 'Buka aplikasi ASDrive dan pastikan lokasi serta koneksi internet aktif.',
            'not_started' => 'Kendaraan sudah diambil. Nyalakan lokasi agar perjalanan Anda terpantau.',
            'admin_ping' => $a->details['message'] ?? 'Admin meminta Anda menghubungi kantor.',
            default => 'Hubungi kantor bila ada kendala.',
        };
    }

    /**
     * Alarm yang sedang aktif untuk ponsel (dipakai aplikasi). `seq` naik tiap alarm; aplikasi berbunyi bila seq baru.
     *
     * @return array<int, array<string, mixed>>
     */
    public function alarmsFor(Booking $booking, TripTrack $track): array
    {
        $this->processAlarmsFor($booking);

        return TripAlert::query()->where('booking_id', $booking->id)->where('status', 'open')->where('phone_alarm_count', '>', 0)
            ->where(fn ($q) => $q->whereNull('snoozed_until')->orWhere('snoozed_until', '<=', now()))
            ->orderByDesc('severity')->get()
            ->map(fn (TripAlert $a) => [
                'id' => $a->id, 'type' => $a->type, 'severity' => $a->severity, 'seq' => $a->phone_alarm_count,
                'title' => $this->driverTitle($a), 'message' => $this->driverBody($a),
            ])->values()->all();
    }

    private function processAlarmsFor(Booking $booking): void
    {
        try {
            if (TripAlert::query()->where('booking_id', $booking->id)->unresolved()->whereNotNull('phone_alarm_due_at')->where('phone_alarm_due_at', '<=', now())->exists()) {
                $this->processAlarms();
            }
        } catch (Throwable $e) {
            report($e);
        }
    }

    /** Admin meminta peminjam menghubungi kantor: alarm di ponsel peminjam. */
    public function pingDriver(Booking $booking, User $admin, ?string $message = null): ?TripAlert
    {
        $track = $booking->track()->first();
        if (! $track || ! $track->isLive()) {
            return null;
        }

        $alert = $this->alerts->raise('admin_ping', $booking, 'info', 'Peringatan dari admin', $message ?: 'Admin meminta Anda menghubungi kantor.',
            ['message' => $message ?: 'Admin meminta Anda menghubungi kantor.', 'by' => $admin->name], $track->last_lat, $track->last_lng,
            notifyAdmins: false, alarmEverySeconds: 45);
        if (! $alert) {
            $alert = TripAlert::query()->where('booking_id', $booking->id)->where('type', 'admin_ping')->unresolved()->first();
            $alert?->update(['phone_alarm_due_at' => now(), 'phone_alarm_count' => 0, 'snoozed_until' => null, 'details' => ['message' => $message ?: 'Admin meminta Anda menghubungi kantor.', 'by' => $admin->name, 'alarm_every_s' => 45]]);
        }
        if ($alert) {
            TripAlertEvent::create(['trip_alert_id' => $alert->id, 'action' => 'note', 'user_id' => $admin->id, 'note' => 'Admin mengirim peringatan ke ponsel peminjam.']);
            $this->processAlarms();
        }

        return $alert;
    }

    // ------------------------------------------------------------------ keluaran untuk aplikasi

    /** @return array<string, mixed> */
    public function payload(Booking $booking, TripTrack $track): array
    {
        return [
            'state' => $track->state,
            'live' => $track->isLive(),
            // Aplikasi berhenti berbagi lokasi bila true.
            'should_stop' => ! $track->isLive(),
            'ended_reason' => $track->ended_reason,
            'distance_to_dest_m' => $track->distance_to_dest_m,
            'config' => [
                'send_interval_seconds' => max(5, self::cfg('send_interval_seconds')),
                'arrival_radius_m' => max(30, self::cfg('arrival_radius_m')),
                'location_off_repeat_seconds' => max(15, self::cfg('location_off_repeat_seconds')),
                'dest_lat' => $booking->dest_lat, 'dest_lng' => $booking->dest_lng,
            ],
        ];
    }

    private function parseTime(mixed $value): ?Carbon
    {
        if (! is_string($value) || $value === '') {
            return null;
        }
        try {
            return Carbon::parse($value)->setTimezone((string) config('app.timezone'));
        } catch (Throwable) {
            return null;
        }
    }
}
