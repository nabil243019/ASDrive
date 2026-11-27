<?php

namespace App\Enums;

enum PhotoType: string
{
    case OdometerStart = 'odometer_start';
    case OdometerEnd = 'odometer_end';

    // Hanya untuk data lama (sebelum revisi). Tidak lagi diminta dari aplikasi.
    case ConditionStart = 'condition_start';
    case ConditionEnd = 'condition_end';
    case Damage = 'damage';

    public function label(): string
    {
        return match ($this) {
            self::OdometerStart => 'Foto Odometer Berangkat',
            self::OdometerEnd => 'Foto Odometer Pengembalian',
            self::ConditionStart => 'Foto Kondisi (arsip)',
            self::ConditionEnd => 'Foto Kondisi (arsip)',
            self::Damage => 'Foto Kerusakan (arsip)',
        };
    }
}
