<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    protected $model = User::class;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->numerify('08##########'),
            'employee_id' => 'EMP-'.fake()->unique()->numerify('####'),
            'password' => 'Password12345',
            'role' => UserRole::Technician->value,
            'is_active' => true,
            'approval_status' => 'approved',
            'email_verified_at' => now(),
        ];
    }

    public function admin(): static
    {
        return $this->state(fn () => ['role' => UserRole::Admin->value, 'employee_id' => null]);
    }

    public function technician(): static
    {
        return $this->state(fn () => ['role' => UserRole::Technician->value]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
