<?php

namespace App\Services\Notifications;

use App\Enums\DeliveryStatus;
use App\Enums\NotificationChannel;
use App\Models\NotificationDelivery;
use App\Services\Notifications\Channels\Channel;
use App\Services\Notifications\Channels\EmailChannel;
use App\Services\Notifications\Channels\PushChannel;
use App\Services\Notifications\Channels\WhatsAppChannel;
use Throwable;

/** Menjalankan satu percobaan pengiriman dan memperbarui riwayat (status jujur). */
class DeliveryDispatcher
{
    public function channel(string $name): ?Channel
    {
        return match ($name) {
            'email' => app(EmailChannel::class),
            'push' => app(PushChannel::class),
            'whatsapp' => app(WhatsAppChannel::class),
            'webpush' => app(\App\Services\Notifications\Channels\WebPushChannel::class),
            default => null,
        };
    }

    /**
     * @return int|null Jeda (detik) sebelum dicoba lagi, atau null bila selesai (sukses/gagal final/dilewati).
     */
    public function process(NotificationDelivery $delivery): ?int
    {
        $channel = $this->channel($delivery->channel instanceof NotificationChannel ? $delivery->channel->value : (string) $delivery->channel);
        $maxTries = (int) config('notifications.retry.tries');

        $delivery->forceFill(['status' => DeliveryStatus::Sending->value])->increment('attempts');
        $delivery->refresh();

        if (! $channel) {
            return $this->finish($delivery, DeliveryResult::skipped('Kanal tidak dikenal.'));
        }

        $user = $delivery->user;
        if (! $user || ! $user->is_active) {
            return $this->finish($delivery, DeliveryResult::skipped('Penerima tidak ditemukan atau tidak aktif.'));
        }

        try {
            $result = $channel->send($delivery, $user);
        } catch (Throwable $e) {
            report($e);
            $result = DeliveryResult::failed('Kesalahan tak terduga: '.mb_substr($e->getMessage(), 0, 250), retryable: true);
        }

        if ($result->status === DeliveryStatus::Failed && $result->retryable && $delivery->attempts < $maxTries) {
            $backoff = config('notifications.retry.backoff');
            $delay = $result->retryAfterSeconds ?: (int) ($backoff[min($delivery->attempts - 1, count($backoff) - 1)] ?? 600);
            $delivery->forceFill([
                'status' => DeliveryStatus::Queued->value,
                'last_error' => $result->error,
                'provider_response' => $result->response ?: null,
            ])->save();

            return $delay;
        }

        return $this->finish($delivery, $result);
    }

    private function finish(NotificationDelivery $delivery, DeliveryResult $r): ?int
    {
        $delivery->forceFill([
            'status' => $r->status->value,
            'provider_reference' => $r->reference ?? $delivery->provider_reference,
            'provider_response' => $r->response ?: $delivery->provider_response,
            'last_error' => $r->error,
            'sent_at' => $r->status === DeliveryStatus::Sent ? now() : $delivery->sent_at,
            'failed_at' => $r->status === DeliveryStatus::Failed ? now() : null,
        ])->save();

        return null;
    }
}
