<?php

namespace Database\Factories;

use App\Enums\CalendarView;
use App\Models\DisplayScreen;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DisplayScreen>
 */
class DisplayScreenFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Pantalla del taller',
            'token' => DisplayScreen::newToken(),
            'default_view' => CalendarView::Week,
            'idle_seconds' => 120,
            'active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['active' => false]);
    }
}
