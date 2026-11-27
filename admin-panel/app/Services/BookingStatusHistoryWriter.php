<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingStatusHistory;
use App\Models\User;

/** Pencatat baris riwayat tanpa perubahan status (mis. ganti tujuan). */
class BookingStatusHistoryWriter
{
    public static function note(Booking $booking, ?User $by, string $note): void
    {
        BookingStatusHistory::create([
            'booking_id' => $booking->id,
            'from_status' => $booking->status->value,
            'to_status' => $booking->status->value,
            'changed_by' => $by?->id,
            'note' => $note,
        ]);
    }
}
