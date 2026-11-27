<?php

namespace App\Services;

use App\Jobs\SendNotificationDelivery;
use App\Models\AppNotification;
use App\Models\Booking;
use App\Models\NotificationDelivery;
use App\Models\User;
use Illuminate\Database\QueryException;

/**
 * Pusat notifikasi. Satu pemanggilan membuat:
 *  1. notifikasi dalam aplikasi (app_notifications) -> selalu, dan
 *  2. satu baris notification_deliveries per kanal luar (email/push/whatsapp) sesuai
 *     config('notifications.events'), lalu mengantrekan pengirimannya.
 * Status pada riwayat hanya berubah oleh hasil pengiriman nyata (lihat DeliveryDispatcher).
 */
class NotificationService
{
    public function __construct(private ?array $channelMapOverride = null) {}

    /**
     * @param  string|null  $dedupeKey  Jika diisi, notifikasi yang sama untuk pengguna yang sama tidak dibuat dua kali.
     */
    public function notify(
        User|int $user,
        string $type,
        string $title,
        ?string $body = null,
        array $data = [],
        ?string $dedupeKey = null,
    ): ?AppNotification {
        $userId = $user instanceof User ? $user->id : $user;

        if ($dedupeKey !== null
            && AppNotification::where('user_id', $userId)->where('dedupe_key', $dedupeKey)->exists()) {
            return null;
        }

        try {
            $notification = AppNotification::create([
                'user_id' => $userId,
                'type' => $type,
                'title' => $title,
                'body' => $body,
                'data' => $data ?: null,
                'dedupe_key' => $dedupeKey,
            ]);
        } catch (QueryException $e) {
            // Balapan: pemanggil lain sudah membuat notifikasi dengan dedupe_key sama.
            if ($dedupeKey !== null && AppNotification::where('user_id', $userId)->where('dedupe_key', $dedupeKey)->exists()) {
                return null;
            }
            throw $e;
        }

        $this->queueExternal($userId, $type, $title, $body, $data, $dedupeKey);

        return $notification;
    }

    public function notifyAdmins(
        string $type,
        string $title,
        ?string $body = null,
        array $data = [],
        ?string $dedupeKey = null,
    ): int {
        $count = 0;

        User::query()->admins()->active()->pluck('id')->each(function (int $id) use (&$count, $type, $title, $body, $data, $dedupeKey) {
            if ($this->notify($id, $type, $title, $body, $data, $dedupeKey)) {
                $count++;
            }
        });

        return $count;
    }

    /** @return array<int, string> */
    public function channelsFor(string $type): array
    {
        $map = $this->channelMapOverride ?? config('notifications.events', []);

        return array_values(array_diff($map[$type] ?? [], ['database']));
    }

    private function queueExternal(int $userId, string $type, string $title, ?string $body, array $data, ?string $dedupeKey): void
    {
        $channels = $this->channelsFor($type);
        if (! $channels) {
            return;
        }

        $payload = $this->buildPayload($data, $body);
        $bookingId = isset($data['booking_id']) ? (int) $data['booking_id'] : null;

        foreach ($channels as $channel) {
            try {
                $delivery = NotificationDelivery::create([
                    'user_id' => $userId,
                    'event_type' => $type,
                    'channel' => $channel,
                    'status' => 'queued',
                    'title' => $title,
                    'body' => $body,
                    'payload' => $payload,
                    'dedupe_key' => $dedupeKey,
                    'booking_id' => $bookingId,
                ]);
            } catch (QueryException) {
                continue; // dedupe unik (user, kanal, kunci): sudah pernah diantrekan
            }

            SendNotificationDelivery::dispatch($delivery->id);
        }
    }

    /** Data terstruktur untuk templat (WhatsApp) dan klien. @return array<string, mixed> */
    private function buildPayload(array $data, ?string $body): array
    {
        $payload = $data;
        $payload['detail'] ??= $body;

        if (! empty($data['booking_id']) && ($b = Booking::find($data['booking_id']))) {
            $payload['vehicle'] ??= trim(($b->vehicle_name_snapshot ?? '').' '.($b->plate_snapshot ?? ''));
            $payload['pickup'] ??= $b->pickup_date?->format('d/m/Y');
            $payload['reason'] ??= $b->rejection_reason;
        }

        return $payload;
    }
}
