<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderAssignment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkOrderAssignment>
 */
class WorkOrderAssignmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'work_order_id' => WorkOrder::factory(),
            'user_id' => User::factory()->technician(),
            'date' => fake()->dateTimeBetween('2027-01-01', '2027-12-31')->format('Y-m-d'),
            'starts_at' => null,
            'ends_at' => null,
        ];
    }

    public function on(string $date, ?string $startsAt = null, ?string $endsAt = null): static
    {
        return $this->state(fn () => ['date' => $date, 'starts_at' => $startsAt, 'ends_at' => $endsAt]);
    }
}
