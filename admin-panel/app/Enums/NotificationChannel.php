<?php

namespace App\Enums;

enum NotificationChannel: string
{
    case Database = 'database';
    case Email = 'email';
    case Push = 'push';
    case WhatsApp = 'whatsapp';
    case WebPush = 'webpush';

    public function label(): string
    {
        return match ($this) {
            self::Database => 'Dalam Aplikasi',
            self::Email => 'Email',
            self::Push => 'Push',
            self::WhatsApp => 'WhatsApp',
            self::WebPush => 'Notifikasi Peramban',
        };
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
