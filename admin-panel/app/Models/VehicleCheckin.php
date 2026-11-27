<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VehicleCheckin extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'returned_at' => 'datetime',
            'verified_at' => 'datetime',
            'odometer_end' => 'float',
            'distance_km' => 'float',
            'qr_verified_at' => 'datetime',
            'qr_lat' => 'float',
            'qr_lng' => 'float',
            'qr_distance_m' => 'integer',
            'qr_location_ok' => 'boolean',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function performer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(VehiclePhoto::class, 'checkin_id');
    }
}
