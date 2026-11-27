<?php

namespace App\Services\Notifications\Channels;

use App\Models\NotificationDelivery;
use App\Models\PushSubscription;
use App\Models\User;
use App\Services\Notifications\DeliveryResult;
use App\Services\WebPush\WebPushClient;

/** Notifikasi ke peramban admin dan teknisi (HP/tablet/laptop) — tetap muncul walau dasbor tidak dibuka. Butuh HTTPS. */
class WebPushChannel implements Channel
{
    public function __construct(private WebPushClient $client) {}

    public function isConfigured(): bool
    {
        return function_exists('openssl_pkey_derive') && PushSubscription::query()->exists();
    }

    public function configurationHint(): string
    {
        return 'Buka dasbor lewat HTTPS (atau localhost), lalu aktifkan notifikasi pada setiap perangkat (admin: ikon bunyi di bilah atas; teknisi: menu Profil).';
    }

    public function send(NotificationDelivery $delivery, User $user): DeliveryResult
    {
        $subs = PushSubscription::query()->where('user_id', $user->id)->get();
        if ($subs->isEmpty()) {
            return DeliveryResult::skipped('Pengguna belum mengaktifkan notifikasi peramban di perangkat mana pun.');
        }

        $payload = [
            'title' => $delivery->title,
            'body' => (string) $delivery->body,
            'url' => $user->isAdmin()
                ? ($delivery->booking_id ? route('admin.bookings.show', $delivery->booking_id, false) : '/admin')
                : ($delivery->booking_id ? route('app.bookings.show', $delivery->booking_id, false) : '/app'),
            'tag' => $delivery->event_type.'-'.($delivery->booking_id ?? $delivery->id),
        ];

        $accepted = 0;
        $retryable = false;
        $results = [];
        foreach ($subs as $s) {
            $r = $this->client->send($s, $payload);
            if ($r['ok']) {
                $accepted++;
                $s->update(['last_success_at' => now(), 'failure_count' => 0]);
            } elseif ($r['gone']) {
                $s->delete(); // langganan sudah tidak berlaku
            } else {
                $retryable = $retryable || $r['retryable'];
                $s->increment('failure_count');
            }
            $results[] = ['device' => substr($s->endpoint_hash, 0, 8), 'http' => $r['http'], 'ok' => $r['ok']];
        }

        if ($accepted > 0) {
            return DeliveryResult::sent(null, ['devices' => $results]);
        }

        return DeliveryResult::failed('Layanan push peramban tidak menerima pesan.', $retryable, ['devices' => $results]);
    }
}
