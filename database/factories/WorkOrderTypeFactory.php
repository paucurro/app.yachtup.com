<?php

namespace Database\Factories;

use App\Enums\WorkOrderTypeMode;
use App\Models\WorkOrderType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkOrderType>
 */
class WorkOrderTypeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->randomElement(['Mantenimiento de motor', 'Reparación de motor', 'Reductora', 'Mandos electrónicos', 'Transmisión', 'Hélice de proa', 'Estabilizadores', 'Generador']).' '.fake()->unique()->numberBetween(1, 9999),
            'color' => fake()->hexColor(),
            'mode' => WorkOrderTypeMode::FreeText,
            'fields_schema' => null,
            'active' => true,
        ];
    }

    public function withFields(): static
    {
        return $this->state(fn () => [
            'mode' => WorkOrderTypeMode::Fields,
            'fields_schema' => [
                ['key' => 'horas_motor', 'label' => 'Horas de motor', 'type' => 'numero', 'required' => true],
                ['key' => 'estado_anodos', 'label' => 'Estado de los ánodos', 'type' => 'selector', 'required' => false, 'options' => ['Bueno', 'Desgastado', 'Sustituido']],
            ],
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['active' => false]);
    }
}
