<?php

namespace Database\Factories;

use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Vehicle> */
class VehicleFactory extends Factory
{
    protected $model = Vehicle::class;

    public function definition(): array
    {
        return [
            'brand' => fake()->randomElement(['Toyota', 'Mitsubishi', 'Suzuki', 'Daihatsu']),
            'model' => fake()->randomElement(['Avanza', 'Xpander', 'APV', 'Gran Max']),
            'license_plate' => 'B '.fake()->unique()->numberBetween(1000, 9999).' '.strtoupper(fake()->lexify('???')),
            'year' => fake()->numberBetween(2018, 2025),
            'color' => fake()->randomElement(['Putih', 'Hitam', 'Silver']),
            'seats' => 7,
            'fuel_type' => 'Bensin',
            'status' => 'available',
        ];
    }

    public function maintenance(): static
    {
        return $this->state(fn () => ['status' => 'maintenance']);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['status' => 'inactive']);
    }
}
