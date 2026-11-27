<?php

namespace App\Enums;

/**
 * Status operasional yang diatur administrator.
 * Ketersediaan sebenarnya (Dipesan / Sedang Digunakan) dihitung dari jadwal
 * peminjaman, lihat App\Models\Vehicle::liveStatus().
 */
enum VehicleStatus: string
{
    case Available = 'available';
    case Maintenance = 'maintenance';
    case Inactive = 'inactive';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Beroperasi',
            self::Maintenance => 'Dalam Perawatan',
            self::Inactive => 'Nonaktif',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        $out = [];
        foreach (self::cases() as $case) {
            $out[$case->value] = $case->label();
        }

        return $out;
    }
}
