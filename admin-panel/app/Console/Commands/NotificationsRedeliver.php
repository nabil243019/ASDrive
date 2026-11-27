<?php

namespace App\Console\Commands;

use App\Enums\DeliveryStatus;
use App\Jobs\SendNotificationDelivery;
use App\Models\NotificationDelivery;
use Illuminate\Console\Command;

class NotificationsRedeliver extends Command
{
    protected $signature = 'notifications:redeliver {--minutes=15 : Antre/mengirim lebih lama dari ini dianggap macet}';

    protected $description = 'Antrekan ulang pengiriman notifikasi yang macet (antre/mengirim terlalu lama) agar tidak hilang.';

    public function handle(): int
    {
        $max = (int) config('notifications.retry.tries');
        $stale = NotificationDelivery::query()
            ->whereIn('status', [DeliveryStatus::Queued->value, DeliveryStatus::Sending->value])
            ->where('updated_at', '<', now()->subMinutes((int) $this->option('minutes')))
            ->where('attempts', '<', $max)
            ->limit(500)->get();

        foreach ($stale as $d) {
            SendNotificationDelivery::dispatch($d->id);
        }

        // Yang sudah melewati batas percobaan ditandai gagal (bukan dibiarkan "antre" selamanya).
        $dead = NotificationDelivery::query()
            ->whereIn('status', [DeliveryStatus::Queued->value, DeliveryStatus::Sending->value])
            ->where('updated_at', '<', now()->subMinutes((int) $this->option('minutes')))
            ->where('attempts', '>=', $max)
            ->update(['status' => DeliveryStatus::Failed->value, 'failed_at' => now(), 'last_error' => 'Melebihi batas percobaan pengiriman.']);

        $this->info("Diantrekan ulang: {$stale->count()}; ditandai gagal: {$dead}.");

        return self::SUCCESS;
    }
}
