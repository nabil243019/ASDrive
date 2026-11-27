<?php

namespace App\Jobs;

use App\Enums\DeliveryStatus;
use App\Models\NotificationDelivery;
use App\Services\Notifications\DeliveryDispatcher;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Satu pekerjaan = satu pengiriman (penerima x kanal). Idempoten: baris yang sudah final
 * (sent/delivered/failed/skipped) tidak diproses ulang. Percobaan ulang diatur manual dan dibatasi.
 */
class SendNotificationDelivery implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 0; // batas percobaan dikelola lewat kolom attempts + config('notifications.retry.tries')

    public int $timeout = 60;

    public function __construct(public int $deliveryId)
    {
        // Jangan dikirim sebelum transaksi basis data yang membuatnya ter-commit.
        $this->afterCommit();
    }

    public function handle(DeliveryDispatcher $dispatcher): void
    {
        $delivery = NotificationDelivery::find($this->deliveryId);
        if (! $delivery || $delivery->status->isFinal()) {
            return;
        }

        $delay = $dispatcher->process($delivery);
        if ($delay !== null) {
            $this->release($delay);
        }
    }

    public function failed(\Throwable $e): void
    {
        NotificationDelivery::whereKey($this->deliveryId)
            ->whereNotIn('status', [DeliveryStatus::Sent->value, DeliveryStatus::Delivered->value])
            ->update(['status' => DeliveryStatus::Failed->value, 'failed_at' => now(), 'last_error' => mb_substr($e->getMessage(), 0, 500)]);
    }
}
