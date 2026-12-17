<?php

namespace Database\Factories;

use App\Models\Boat;
use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Boat>
 */
class BoatFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'name' => fake()->unique()->firstName().' '.fake()->randomElement(['I', 'II', 'III', 'Blue', 'Mar']),
            'model' => fake()->randomElement(['Sunseeker Manhattan 55', 'Princess V58', 'Beneteau Oceanis 46.1', 'Lagoon 450']),
            'registration' => '7ª PM-'.fake()->numerify('#-###-##'),
            'port_id' => null,
            'pontoon' => fake()->randomElement(['A', 'B', 'C', 'D']),
            'berth' => (string) fake()->numberBetween(1, 120),
            'tech_sheet' => null,
            'notes' => null,
        ];
    }
}
