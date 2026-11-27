<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Status pelacakan live satu peminjaman (1 : 1 dengan bookings). Posisi berasal dari ponsel peminjam.
 */
class TripTrack extends Model
{
    public const LIVE_STATES = ['waiting', 'active', 'location_off', 'signal_lost'];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'has_departed' => 'boolean',
            'opened_at' => 'datetime', 'started_at' => 'datetime', 'last_point_at' => 'datetime', 'last_seen_at' => 'datetime',
            'stopped_since' => 'datetime', 'location_off_since' => 'datetime', 'ended_at' => 'datetime',
            'last_lat' => 'float', 'last_lng' => 'float', 'last_speed_kph' => 'float', 'last_accuracy_m' => 'float',
            'distance_to_dest_m' => 'integer',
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

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(TripAlert::class, 'booking_id', 'booking_id');
    }

    public function scopeLive($q)
    {
        return $q->whereIn('state', self::LIVE_STATES);
    }

    public function isLive(): bool
    {
        return in_array($this->state, self::LIVE_STATES, true);
    }

    /** Kunci tampilan: waiting | moving | active | location_off | signal_lost | arrived | ended. Berhenti di jalan tidak dibedakan (bukan peringatan). */
    public function displayKey(): string
    {
        if ($this->state === 'active') {
            return $this->motion === 'moving' ? 'moving' : 'active';
        }

        return $this->state;
    }

    /** @return array{label: string, color: string} */
    public function display(): array
    {
        return match ($this->displayKey()) {
            'waiting' => ['label' => 'Menunggu lokasi dinyalakan', 'color' => 'secondary'],
            'moving' => ['label' => 'Bergerak', 'color' => 'success'],
            'active' => ['label' => 'Lokasi aktif', 'color' => 'success'],
            'location_off' => ['label' => 'Lokasi dimatikan', 'color' => 'danger'],
            'signal_lost' => ['label' => 'Sinyal hilang', 'color' => 'danger'],
            'arrived' => ['label' => 'Sudah tiba di tujuan', 'color' => 'primary'],
            default => ['label' => 'Selesai', 'color' => 'secondary'],
        };
    }
}
