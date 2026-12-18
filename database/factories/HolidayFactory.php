<?php

namespace Database\Factories;

use App\Enums\HolidayScope;
use App\Models\Holiday;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Holiday>
 */
class HolidayFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'date' => fake()->dateTimeBetween('2027-01-01', '2027-12-31')->format('Y-m-d'),
            'name' => fake()->randomElement(['Año Nuevo', 'Día de las Illes Balears', 'Fiesta del Trabajo']),
            'scope' => HolidayScope::National,
            'locality' => null,
        ];
    }

    public function local(string $locality): static
    {
        return $this->state(fn () => ['scope' => HolidayScope::Local, 'locality' => $locality]);
    }
}
