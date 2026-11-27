<?php

namespace App\Models;

use App\Enums\BookingStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Booking extends Model
{
    use HasFactory;

    /**
     * Kolom sensitif (user_id, status, approved_by, snapshot) TIDAK dapat diisi massal.
     * Ditetapkan hanya oleh BookingService.
     */
    protected $fillable = [
        'vehicle_id', 'pickup_date', 'start_location', 'destination',
        'start_lat', 'start_lng', 'dest_lat', 'dest_lng',
        'round_trip', 'route_distance_km', 'route_duration_min', 'route_polyline', 'route_provider',
        'purpose', 'notes', 'contact_phone',
    ];

    protected function casts(): array
    {
        return [
            'status' => BookingStatus::class,
            'pickup_date' => 'date:Y-m-d',
            'decided_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'finished_at' => 'datetime',
            'detail_purged_at' => 'datetime',
            'start_lat' => 'float',
            'start_lng' => 'float',
            'dest_lat' => 'float',
            'dest_lng' => 'float',
            'round_trip' => 'boolean',
            'route_distance_km' => 'float',
            'route_duration_min' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(BookingStatusHistory::class)->orderBy('created_at')->orderBy('id');
    }

    public function checkout(): HasOne
    {
        return $this->hasOne(VehicleCheckout::class);
    }

    public function checkin(): HasOne
    {
        return $this->hasOne(VehicleCheckin::class);
    }

    public function track(): HasOne
    {
        return $this->hasOne(TripTrack::class);
    }

    public function plannedRoute(): HasOne
    {
        return $this->hasOne(PlannedRoute::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(VehiclePhoto::class);
    }

    public function destinationChanges(): HasMany
    {
        return $this->hasMany(BookingDestinationChange::class)->orderBy('created_at')->orderBy('id');
    }

    /** Jarak total rute (km): sekali jalan, atau dua kali bila pulang-pergi. */
    public function getTotalDistanceKmAttribute(): ?float
    {
        return $this->route_distance_km === null ? null : round($this->route_distance_km * ($this->round_trip ? 2 : 1), 1);
    }

    /** Peminjaman yang membuat kendaraan tidak tersedia (belum dikembalikan). */
    public function scopeBlocking(Builder $query): Builder
    {
        return $query->whereIn('status', BookingStatus::blockingValues());
    }

    public function scopeForUser(Builder $query, User $user): Builder
    {
        return $query->where('user_id', $user->id);
    }

    /** Foto dan jejak lokasi sudah dihapus oleh retensi; ringkasan tetap ada. */
    public function getIsDetailPurgedAttribute(): bool
    {
        return $this->detail_purged_at !== null;
    }
}
