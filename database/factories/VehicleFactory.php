<?php

namespace Database\Factories;

use App\Enums\VehicleType;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vehicle>
 */
class VehicleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->randomElement(['Furgoneta', 'Coche']).' '.fake()->unique()->numberBetween(1, 999),
            'plate' => fake()->unique()->bothify('####???'),
            'type' => VehicleType::Van,
        ];
    }
}
