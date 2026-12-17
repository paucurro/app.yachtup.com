<?php

namespace Database\Factories;

use App\Enums\Language;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'role' => Role::Technician,
            'color' => fake()->hexColor(),
            'active' => true,
            'locale' => Language::Spanish,
        ];
    }

    public function admin(): static
    {
        return $this->state(fn () => ['role' => Role::Admin]);
    }

    public function office(): static
    {
        return $this->state(fn () => ['role' => Role::Office]);
    }

    public function technician(): static
    {
        return $this->state(fn () => ['role' => Role::Technician]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['active' => false]);
    }
}
