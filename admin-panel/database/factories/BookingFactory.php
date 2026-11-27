<?php

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Booking> */
class BookingFactory extends Factory
{
    protected $model = Booking::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'vehicle_id' => Vehicle::factory(),
            'pickup_date' => now()->addDays(2)->toDateString(),
            'start_location' => 'Kantor ASNET',
            'destination' => 'Lokasi Pelanggan',
            'purpose' => 'Instalasi jaringan',
            'status' => BookingStatus::Pending->value,
            'vehicle_name_snapshot' => fn (array $attrs) => Vehicle::find($attrs['vehicle_id'])->name,
            'plate_snapshot' => fn (array $attrs) => Vehicle::find($attrs['vehicle_id'])->license_plate,
        ];
    }

    public function status(BookingStatus $status): static
    {
        return $this->state(fn () => ['status' => $status->value]);
    }

    public function on(string $pickupDate): static
    {
        return $this->state(fn () => ['pickup_date' => $pickupDate]);
    }
}
