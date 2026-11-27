<?php

namespace App\Services\Notifications\Channels;

use App\Models\DeviceToken;
use App\Models\NotificationDelivery;
use App\Models\User;
use App\Services\Notifications\DeliveryResult;
use App\Services\Notifications\FcmClient;
use Throwable;

class PushChannel implements Channel
{
    public function __construct(private FcmClient $fcm) {}

    public function isConfigured(): bool
    {
        return $this->fcm->isConfigured();
    }

    public function configurationHint(): string
    {
        return 'Set FCM_ENABLED=true, FCM_CREDENTIALS_PATH (berkas JSON akun layanan Firebase di luar repositori), dan FCM_PROJECT_ID.';
    }

    public function send(NotificationDelivery $delivery, User $user): DeliveryResult
    {
        if (! config('notifications.push.enabled')) {
            return DeliveryResult::skipped('Push dimatikan (FCM_ENABLED=false).');
        }
        if (! $this->fcm->isConfigured()) {
            return DeliveryResult::skipped('Kredensial FCM belum dikonfigurasi.');
        }
        // Notifikasi push WAJIB: tidak ada pengaturan pengguna untuk mematikannya.

        $tokens = DeviceToken::query()->where('user_id', $user->id)->active()->get();
        if ($tokens->isEmpty()) {
            return DeliveryResult::skipped('Pengguna belum memiliki perangkat terdaftar untuk push.');
        }

        $data = array_merge(
            ['event' => $delivery->event_type, 'delivery_id' => (string) $delivery->id],
            $delivery->booking_id ? ['booking_id' => (string) $delivery->booking_id] : [],
            // Tag = kunci dedupe; notifikasi lokal terjadwal di ponsel memakai tag yang sama sehingga tidak dobel.
            $delivery->dedupe_key ? ['tag' => (string) $delivery->dedupe_key] : [],
        );

        $results = [];
        $accepted = 0;
        $retryable = false;
        $retryAfter = null;

        foreach ($tokens as $t) {
            try {
                $r = $this->fcm->send($t->token, $delivery->title, (string) $delivery->body, $data);
            } catch (Throwable $e) {
                $r = ['ok' => false, 'http' => 0, 'retryable' => true, 'message' => mb_substr($e->getMessage(), 0, 200)];
            }

            if ($r['ok']) {
                $accepted++;
                $t->update(['last_seen_at' => now()]);
            } elseif (! empty($r['invalid_token'])) {
                // Token tidak lagi valid: cabut agar tidak dipakai lagi.
                $t->update(['revoked_at' => now()]);
            } elseif (! empty($r['retryable'])) {
                $retryable = true;
                $retryAfter = $r['retry_after'] ?? $retryAfter;
            }

            $results[] = ['device' => substr($t->token_hash, 0, 8), 'ok' => $r['ok'], 'http' => $r['http'], 'code' => $r['error_code'] ?? null];
        }

        if ($accepted > 0) {
            return DeliveryResult::sent(null, ['devices' => $results]);
        }

        return DeliveryResult::failed(
            $retryable ? 'FCM sementara tidak tersedia atau dibatasi.' : 'Seluruh token perangkat ditolak FCM.',
            $retryable,
            ['devices' => $results],
            $retryAfter,
        );
    }
}
