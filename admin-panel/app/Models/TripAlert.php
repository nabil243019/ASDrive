<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TripAlert extends Model
{
    public const TYPES = [
        'location_off' => 'Lokasi dimatikan',
        'signal_lost' => 'Sinyal lokasi hilang',
        'long_stop' => 'Berhenti sebelum tujuan',
        'not_started' => 'Lokasi belum dinyalakan',
        'admin_ping' => 'Peringatan dari admin',
    ];

    public const STATUSES = ['open' => 'Terbuka', 'acknowledged' => 'Sedang ditangani', 'resolved' => 'Selesai'];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'details' => 'array',
            'started_at' => 'datetime', 'last_seen_at' => 'datetime', 'resolved_at' => 'datetime', 'notified_at' => 'datetime',
            'acknowledged_at' => 'datetime', 'phone_alarm_due_at' => 'datetime', 'driver_ack_at' => 'datetime', 'snoozed_until' => 'datetime',
            'latitude' => 'float', 'longitude' => 'float',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(TripAlertEvent::class)->orderBy('created_at')->orderBy('id');
    }

    public function scopeUnresolved($q)
    {
        return $q->whereIn('status', ['open', 'acknowledged']);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
