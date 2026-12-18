<?php

namespace Database\Factories;

use App\Enums\WorkOrderStatus;
use App\Models\Boat;
use App\Models\Client;
use App\Models\WorkOrder;
use App\Models\WorkOrderType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkOrder>
 */
class WorkOrderFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'year' => (int) now()->year,
            'sequence' => fake()->unique()->numberBetween(1000, 999999),
            'code' => fn (array $attributes) => sprintf('T-%d-%04d', $attributes['year'], $attributes['sequence']),
            'client_id' => Client::factory(),
            'boat_id' => fn (array $attributes) => Boat::factory()->create(['client_id' => $attributes['client_id']])->id,
            'work_order_type_id' => WorkOrderType::factory(),
            'title' => fake()->randomElement([
                'Revisión de motores', 'Cambio de ánodos', 'Antifouling y pulido de casco',
                'Avería en el generador', 'Instalación de plotter', 'Revisión del aire acondicionado',
            ]),
            'description' => fake()->optional()->sentence(12),
            'status' => WorkOrderStatus::Pending,
            'created_by' => null,
        ];
    }

    public function status(WorkOrderStatus $status): static
    {
        return $this->state(fn () => ['status' => $status]);
    }
}
