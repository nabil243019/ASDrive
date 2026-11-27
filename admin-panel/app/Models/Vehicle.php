<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Enums\VehicleStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vehicle extends Model
{
    use HasFactory;

    protected $fillable = [
        'brand', 'model', 'license_plate', 'year', 'color', 'seats',
        'fuel_type', 'description', 'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => VehicleStatus::class,
            'year' => 'integer',
            'seats' => 'integer',
        ];
    }

    /**
     * Format baku nomor polisi: huruf besar, "B 1234 XYZ".
     * Nomor yang tidak cocok pola Indonesia hanya dirapikan (huruf besar, spasi tunggal).
     */
    public static function normalizePlate(?string $plate): string
    {
        $plate = strtoupper(trim((string) preg_replace('/\s+/', ' ', (string) $plate)));

        if (preg_match('/^([A-Z]{1,2})\s?(\d{1,4})\s?([A-Z]{0,3})$/', $plate, $m)) {
            return trim($m[1].' '.$m[2].' '.$m[3]);
        }

        return $plate;
    }

    public function setLicensePlateAttribute(?string $value): void
    {
        $this->attributes['license_plate'] = self::normalizePlate($value);
    }

    /** Contoh: "Toyota Avanza — B 1234 XYZ" */
    public function getDisplayNameAttribute(): string
    {
        return trim($this->brand.' '.$this->model).' — '.$this->license_plate;
    }

    public function getNameAttribute(): string
    {
        return trim($this->brand.' '.$this->model);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /** Kendaraan yang boleh dipesan (status operasional = Beroperasi). */
    public function scopeBookable(Builder $query): Builder
    {
        return $query->where('status', VehicleStatus::Available->value);
    }

    /**
     * Menambahkan penanda ketersediaan langsung (in_use_now, reserved_now) dari tabel peminjaman.
     * Tanpa tanggal kembali: kendaraan terpakai sejak diambil sampai dikembalikan, dan "dipesan"
     * sejak pesanan diajukan/disetujui sampai diambil.
     */
    public function scopeWithLiveFlags(Builder $query): Builder
    {
        return $query->withExists([
            'bookings as in_use_now' => fn ($q) => $q->where('status', BookingStatus::InUse->value),
            'bookings as reserved_now' => fn ($q) => $q
                ->whereIn('status', array_values(array_diff(BookingStatus::blockingValues(), [BookingStatus::InUse->value]))),
        ]);
    }

    /**
     * Status ketersediaan saat ini. Hanya "tersedia" yang bisa dipinjam; sisanya tidak tersedia.
     *
     * @return array{key: string, label: string, color: string, bookable: bool}
     */
    public function liveStatus(): array
    {
        if ($this->status === VehicleStatus::Inactive) {
            return ['key' => 'inactive', 'label' => 'Nonaktif', 'color' => 'secondary', 'bookable' => false];
        }

        if ($this->status === VehicleStatus::Maintenance) {
            return ['key' => 'maintenance', 'label' => 'Dalam Perawatan', 'color' => 'warning', 'bookable' => false];
        }

        $inUse = $this->getAttribute('in_use_now');
        $reserved = $this->getAttribute('reserved_now');

        if ($inUse === null || $reserved === null) {
            $inUse = $this->bookings()->where('status', BookingStatus::InUse->value)->exists();
            $reserved = $this->bookings()
                ->whereIn('status', array_values(array_diff(BookingStatus::blockingValues(), [BookingStatus::InUse->value])))->exists();
        }

        if ($inUse) {
            return ['key' => 'in_use', 'label' => 'Sedang Dipakai', 'color' => 'danger', 'bookable' => false];
        }

        if ($reserved) {
            return ['key' => 'reserved', 'label' => 'Sudah Dipesan', 'color' => 'danger', 'bookable' => false];
        }

        return ['key' => 'available', 'label' => 'Tersedia', 'color' => 'success', 'bookable' => true];
    }
}
