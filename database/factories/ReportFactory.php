<?php

namespace Database\Factories;

use App\Enums\ReportStatus;
use App\Models\Report;
use App\Models\WorkOrderAssignment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Report>
 */
class ReportFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'work_order_assignment_id' => WorkOrderAssignment::factory(),
            'work_order_id' => fn (array $attributes) => self::assignment($attributes['work_order_assignment_id'])->work_order_id,
            'user_id' => fn (array $attributes) => self::assignment($attributes['work_order_assignment_id'])->user_id,
            'date' => fn (array $attributes) => self::assignment($attributes['work_order_assignment_id'])->date->toDateString(),
            'status' => ReportStatus::Draft,
        ];
    }

    private static function assignment(mixed $id): WorkOrderAssignment
    {
        return WorkOrderAssignment::query()->whereKey($id)->firstOrFail();
    }

    public function forAssignment(WorkOrderAssignment $assignment): static
    {
        return $this->state(fn () => [
            'work_order_assignment_id' => $assignment->id,
            'work_order_id' => $assignment->work_order_id,
            'user_id' => $assignment->user_id,
            'date' => $assignment->date->toDateString(),
        ]);
    }

    public function submitted(): static
    {
        return $this->state(fn () => ['status' => ReportStatus::Submitted, 'submitted_at' => now()]);
    }

    public function signed(): static
    {
        return $this->state(fn () => [
            'status' => ReportStatus::Signed,
            'submitted_at' => now(),
            'signed_at' => now(),
            'signed_by' => fake()->name(),
        ]);
    }
}
