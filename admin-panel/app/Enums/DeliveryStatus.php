<?php

namespace App\Enums;

enum DeliveryStatus: string
{
    case Queued = 'queued';
    case Sending = 'sending';
    /** Diterima/diserahkan ke penyedia (SMTP/FCM/WhatsApp). BELUM berarti sampai ke penerima. */
    case Sent = 'sent';
    /** Penyedia mengonfirmasi sampai (hanya bila penyedia memberi bukti, mis. webhook WhatsApp). */
    case Delivered = 'delivered';
    case Failed = 'failed';
    case Skipped = 'skipped';

    public function label(): string
    {
        return match ($this) {
            self::Queued => 'Antre',
            self::Sending => 'Mengirim',
            self::Sent => 'Terkirim ke Penyedia',
            self::Delivered => 'Sampai',
            self::Failed => 'Gagal',
            self::Skipped => 'Dilewati',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Queued, self::Sending => 'secondary',
            self::Sent => 'primary',
            self::Delivered => 'success',
            self::Failed => 'danger',
            self::Skipped => 'warning',
        };
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::Sent, self::Delivered, self::Failed, self::Skipped], true);
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        $out = [];
        foreach (self::cases() as $c) {
            $out[$c->value] = $c->label();
        }

        return $out;
    }
}
