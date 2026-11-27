<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PlannedRoute extends Model
{
    protected $guarded = [];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function points(): HasMany
    {
        return $this->hasMany(PlannedRoutePoint::class)->orderBy('seq');
    }

    /** @return array<int, array{0: float, 1: float}> */
    public function polyline(): array
    {
        return $this->points->map(fn ($p) => [(float) $p->latitude, (float) $p->longitude])->all();
    }
}
