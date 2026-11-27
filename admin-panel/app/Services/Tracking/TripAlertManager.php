<?php

namespace App\Services\Tracking;

use App\Models\Booking;
use App\Models\TripAlert;
use App\Models\TripAlertEvent;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Siklus hidup peringatan perjalanan: open -> acknowledged -> resolved.
 * Satu insiden = satu baris (incident_key unik). Kondisi yang berlanjut hanya memperbarui last_seen_at,
 * sehingga admin tidak menerima notifikasi ganda untuk kejadian yang sama.
 */
class TripAlertManager
{
    /** Jenis peringatan -> jenis notifikasi admin (config/notifications.php). */
    private const ADMIN_EVENT = [
        'location_off' => 'trip_location_off',
        'signal_lost' => 'trip_signal_lost',
        'not_started' => 'trip_not_started',
    ];

    public function __construct(private NotificationService $notifications) {}

    public function unresolved(string $type, int $bookingId): ?TripAlert
    {
        return TripAlert::query()->where('type', $type)->where('booking_id', $bookingId)->unresolved()->orderByDesc('id')->first();
    }

    /**
     * Membuka insiden baru atau memperbarui yang masih terbuka.
     *
     * @param  array<string, mixed>  $details
     * @return TripAlert|null Peringatan BARU saja (null bila hanya memperbarui yang sudah ada).
     */
    public function raise(
        string $type,
        Booking $booking,
        string $severity,
        string $title,
        string $body,
        array $details = [],
        ?float $lat = null,
        ?float $lng = null,
        ?Carbon $startedAt = null,
        bool $notifyAdmins = true,
        ?int $alarmEverySeconds = null,
    ): ?TripAlert {
        $existing = $this->unresolved($type, $booking->id);
        if ($existing) {
            $changes = ['last_seen_at' => now(), 'details' => $details + ($existing->details ?? [])];
            if ($lat !== null && $lng !== null) {
                $changes += ['latitude' => $lat, 'longitude' => $lng];
            }
            if ($existing->severity !== $severity && $severity === 'critical') {
                $changes['severity'] = $severity;
            }
            $existing->update($changes);

            return null;
        }

        $startedAt ??= now();
        $key = "{$type}:{$booking->id}:".$startedAt->timestamp;
        $payload = [
            'type' => $type, 'status' => 'open', 'severity' => $severity,
            'booking_id' => $booking->id, 'vehicle_id' => $booking->vehicle_id, 'user_id' => $booking->user_id,
            'started_at' => $startedAt, 'last_seen_at' => now(),
            'latitude' => $lat, 'longitude' => $lng, 'details' => $details + ['alarm_every_s' => $alarmEverySeconds],
            // Alarm pertama di ponsel peminjam langsung berbunyi.
            'phone_alarm_due_at' => $alarmEverySeconds !== null ? now() : null,
        ];

        try {
            $alert = DB::transaction(fn () => TripAlert::create($payload + ['incident_key' => $key]));
        } catch (QueryException) {
            $dup = TripAlert::where('incident_key', $key)->first();

            return $dup && $dup->status !== 'resolved' ? null : TripAlert::create($payload + ['incident_key' => $key.':'.bin2hex(random_bytes(3))]);
        }

        TripAlertEvent::create(['trip_alert_id' => $alert->id, 'action' => 'opened', 'note' => $body]);

        if ($notifyAdmins && isset(self::ADMIN_EVENT[$type])) {
            $n = $this->notifications->notifyAdmins(
                self::ADMIN_EVENT[$type], $title, $body,
                ['booking_id' => $booking->id, 'vehicle_id' => $booking->vehicle_id, 'trip_alert_id' => $alert->id, 'severity' => $severity],
                'tripalert:'.$alert->id,
            );
            if ($n > 0) {
                $alert->update(['notified_at' => now()]);
            }
        }

        return $alert;
    }

    public function resolveAuto(TripAlert $alert, string $note): void
    {
        if ($alert->status === 'resolved') {
            return;
        }
        $alert->update(['status' => 'resolved', 'resolved_at' => now(), 'resolution' => 'auto', 'last_seen_at' => now(), 'phone_alarm_due_at' => null]);
        TripAlertEvent::create(['trip_alert_id' => $alert->id, 'action' => 'resolved', 'note' => $note]);
    }

    /** Menutup semua peringatan terbuka satu peminjaman (opsional hanya jenis tertentu). */
    public function resolveAll(int $bookingId, string $note, ?array $types = null): int
    {
        $n = 0;
        TripAlert::query()->where('booking_id', $bookingId)->unresolved()
            ->when($types, fn ($q) => $q->whereIn('type', $types))->get()
            ->each(function (TripAlert $a) use ($note, &$n) {
                $this->resolveAuto($a, $note);
                $n++;
            });

        return $n;
    }

    public function acknowledge(TripAlert $alert, User $user, ?string $note = null): bool
    {
        if ($alert->status !== 'open') {
            return false;
        }
        $alert->update(['status' => 'acknowledged', 'acknowledged_by' => $user->id, 'acknowledged_at' => now(), 'phone_alarm_due_at' => null]);
        TripAlertEvent::create(['trip_alert_id' => $alert->id, 'action' => 'acknowledged', 'user_id' => $user->id, 'note' => $note]);

        return true;
    }

    public function resolveManual(TripAlert $alert, User $user, string $note): bool
    {
        if ($alert->status === 'resolved') {
            return false;
        }
        $alert->update(['status' => 'resolved', 'resolved_at' => now(), 'resolution' => 'manual', 'handled_by' => $user->id, 'handling_note' => $note, 'phone_alarm_due_at' => null]);
        TripAlertEvent::create(['trip_alert_id' => $alert->id, 'action' => 'resolved', 'user_id' => $user->id, 'note' => $note]);

        return true;
    }

    public function addNote(TripAlert $alert, User $user, string $note): void
    {
        TripAlertEvent::create(['trip_alert_id' => $alert->id, 'action' => 'note', 'user_id' => $user->id, 'note' => mb_substr($note, 0, 500)]);
    }
}
