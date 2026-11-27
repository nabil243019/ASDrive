<?php

namespace App\Services\Notifications\Channels;

use App\Mail\NotificationMail;
use App\Models\NotificationDelivery;
use App\Models\User;
use App\Services\IntegrationLogger;
use App\Services\Notifications\DeliveryResult;
use Illuminate\Support\Facades\Mail;
use Throwable;

class EmailChannel implements Channel
{
    public function __construct(private IntegrationLogger $log) {}

    public function isConfigured(): bool
    {
        if (! config('notifications.email.enabled')) {
            return false;
        }

        return ! in_array(config('mail.default'), ['log', 'array'], true) || ! app()->isProduction();
    }

    public function configurationHint(): string
    {
        return 'Isi MAIL_MAILER=smtp beserta MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD, MAIL_FROM_ADDRESS di .env.';
    }

    public function send(NotificationDelivery $delivery, User $user): DeliveryResult
    {
        if (! config('notifications.email.enabled')) {
            return DeliveryResult::skipped('Kanal email dimatikan (NOTIFY_EMAIL_ENABLED=false).');
        }
        if (! $user->email_notifications) {
            return DeliveryResult::skipped('Pengguna menonaktifkan notifikasi email.');
        }
        if (! $user->email) {
            return DeliveryResult::skipped('Pengguna tidak memiliki alamat email.');
        }

        $mailer = (string) config('mail.default');
        if (in_array($mailer, ['log', 'array'], true)) {
            // Tidak ada pengiriman nyata: jangan dilaporkan sebagai terkirim.
            return DeliveryResult::skipped("MAIL_MAILER={$mailer} tidak mengirim email sungguhan.");
        }

        $start = microtime(true);
        try {
            Mail::to($user->email)->send(new NotificationMail($delivery->title, (string) $delivery->body, $delivery->payload ?? [], $user->name));
        } catch (Throwable $e) {
            $this->log->record('email', 'send', false, null, (int) ((microtime(true) - $start) * 1000), $e->getMessage(), ['delivery_id' => $delivery->id]);

            // Kegagalan SMTP umumnya sementara (koneksi, antrean penuh): coba lagi dengan batas.
            return DeliveryResult::failed('SMTP: '.mb_substr($e->getMessage(), 0, 300), retryable: true);
        }

        $this->log->record('email', 'send', true, null, (int) ((microtime(true) - $start) * 1000), null, ['delivery_id' => $delivery->id]);

        // SMTP hanya menyatakan pesan DITERIMA server email, bukan masuk ke kotak surat penerima.
        return DeliveryResult::sent(null, ['mailer' => $mailer]);
    }
}
