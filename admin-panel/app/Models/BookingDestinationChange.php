<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Riwayat ganti tujuan di tengah peminjaman (titik awal = posisi GPS peminjam saat itu). */
class BookingDestinationChange extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'from_lat' => 'float', 'from_lng' => 'float',
            'previous_lat' => 'float', 'previous_lng' => 'float',
            'new_lat' => 'float', 'new_lng' => 'float',
            'route_distance_km' => 'float',
            'created_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
