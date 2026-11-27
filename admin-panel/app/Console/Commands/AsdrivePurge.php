<?php

namespace App\Console\Commands;

use App\Models\AppNotification;
use App\Models\TripAlert;
use App\Models\IntegrationLog;
use App\Models\NotificationDelivery;
use App\Models\TripLocation;
use Illuminate\Console\Command;

class AsdrivePurge extends Command
{
    /** Nama lama (sebelum berganti nama menjadi ASDrive) tetap berlaku agar panduan lama tidak rusak. */
    protected $aliases = ['adidrive:purge'];

    protected $signature = 'asdrive:purge {--dry-run : Hanya hitung, jangan hapus}';

    protected $description = 'Hapus data yang melewati masa retensi (lokasi ponsel, log integrasi, riwayat notifikasi, peringatan selesai).';

    public function handle(): int
    {
        $c = config('asdrive.retention');
        $dry = (bool) $this->option('dry-run');

        $targets = [
            'Lokasi ponsel perjalanan' => TripLocation::query()->where('recorded_at', '<', now()->subDays($c['trip_locations_days'])),
            'Log integrasi' => IntegrationLog::query()->where('created_at', '<', now()->subDays($c['integration_logs_days'])),
            'Riwayat pengiriman notifikasi (final)' => NotificationDelivery::query()->whereIn('status', ['sent', 'delivered', 'failed', 'skipped'])->where('created_at', '<', now()->subDays($c['notification_deliveries_days'])),
            'Notifikasi dalam aplikasi (sudah dibaca)' => AppNotification::query()->whereNotNull('read_at')->where('created_at', '<', now()->subDays($c['app_notifications_days'])),
            'Peringatan perjalanan selesai' => TripAlert::query()->where('status', 'resolved')->where('resolved_at', '<', now()->subDays($c['resolved_alerts_days'])),
        ];

        foreach ($targets as $label => $query) {
            $n = $dry ? $query->count() : $query->delete();
            $this->line(($dry ? '[uji] ' : '')."{$label}: {$n} baris".($dry ? ' akan dihapus' : ' dihapus'));
        }

        return self::SUCCESS;
    }
}
