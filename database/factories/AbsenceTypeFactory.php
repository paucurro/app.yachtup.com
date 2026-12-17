<?php

namespace Database\Factories;

use App\Models\AbsenceType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AbsenceType>
 */
class AbsenceTypeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(2, true),
            'color' => fake()->hexColor(),
            'blocks_assignment' => false,
        ];
    }

    public function blocking(): static
    {
        return $this->state(fn () => ['blocks_assignment' => true]);
    }
}
