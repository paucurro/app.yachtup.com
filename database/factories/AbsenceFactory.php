<?php

namespace Database\Factories;

use App\Models\Absence;
use App\Models\AbsenceType;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Absence>
 */
class AbsenceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = fake()->dateTimeBetween('2027-01-01', '2027-12-20');

        return [
            'user_id' => User::factory()->technician(),
            'absence_type_id' => AbsenceType::factory(),
            'starts_on' => $start->format('Y-m-d'),
            'ends_on' => (clone $start)->modify('+'.fake()->numberBetween(0, 6).' days')->format('Y-m-d'),
            'half_day' => false,
            'notes' => null,
        ];
    }

    public function on(string $from, ?string $to = null): static
    {
        return $this->state(fn () => ['starts_on' => $from, 'ends_on' => $to ?? $from]);
    }

    public function blocking(): static
    {
        return $this->state(fn () => ['absence_type_id' => AbsenceType::factory()->state(['blocks_assignment' => true])]);
    }

    public function warningOnly(): static
    {
        return $this->state(fn () => ['absence_type_id' => AbsenceType::factory()->state(['blocks_assignment' => false])]);
    }
}
