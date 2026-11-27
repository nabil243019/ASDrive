<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Tujuan yang sering dipakai satu pengguna, agar tinggal diketuk tanpa mencari lagi. */
class FrequentDestination extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['lat' => 'float', 'lng' => 'float', 'use_count' => 'integer', 'last_used_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Koordinat dibulatkan 3 desimal (±110 m) agar tempat yang sama dianggap satu. */
    public static function keyFor(float $lat, float $lng): string
    {
        return md5(number_format($lat, 3, '.', '').','.number_format($lng, 3, '.', ''));
    }
}
