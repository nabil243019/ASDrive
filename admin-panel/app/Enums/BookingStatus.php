<?php

namespace App\Enums;

use App\Support\Settings;

enum BookingStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';
    case InUse = 'in_use';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu Persetujuan',
            self::Approved => 'Disetujui',
            self::Rejected => 'Ditolak',
            self::Cancelled => 'Dibatalkan',
            self::InUse => 'Sedang Digunakan',
            self::Completed => 'Selesai',
        };
    }

    /** Warna Bootstrap untuk lencana status. */
    public function color(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Approved => 'success',
            self::Rejected => 'danger',
            self::Cancelled => 'secondary',
            self::InUse => 'primary',
            self::Completed => 'info',
        };
    }

    /**
     * Status yang membuat kendaraan TIDAK TERSEDIA (peminjaman aktif yang belum dikembalikan).
     * Pesanan ditolak, dibatalkan, dan selesai TIDAK memblokir.
     * Pesanan "Menunggu Persetujuan" memblokir jika pengaturan mengizinkan.
     *
     * @return array<int, string>
     */
    public static function blockingValues(): array
    {
        $values = [self::Approved->value, self::InUse->value];

        if (Settings::bool('booking.pending_blocks_schedule')) {
            $values[] = self::Pending->value;
        }

        return $values;
    }

    /** Peminjaman yang belum berakhir (tampil di tab "Aktif" aplikasi). @return array<int, string> */
    public static function activeValues(): array
    {
        return [self::Pending->value, self::Approved->value, self::InUse->value];
    }

    /** Peminjaman yang sudah berakhir. @return array<int, string> */
    public static function finishedValues(): array
    {
        return [self::Completed->value, self::Rejected->value, self::Cancelled->value];
    }

    /** @return array<string, string> nilai => label */
    public static function options(): array
    {
        $out = [];
        foreach (self::cases() as $case) {
            $out[$case->value] = $case->label();
        }

        return $out;
    }
}
