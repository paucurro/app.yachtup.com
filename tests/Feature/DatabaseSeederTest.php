<?php

use App\Models\AbsenceType;
use App\Models\Port;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\WorkOrderType;
use Database\Seeders\DatabaseSeeder;

test('the demo data covers every role and the four islands', function () {
    $this->seed(DatabaseSeeder::class);

    expect(User::query()->where('role', 'admin')->count())->toBe(1)
        ->and(User::query()->where('role', 'oficina')->count())->toBe(2)
        ->and(User::query()->technicians()->active()->count())->toBe(4)
        ->and(User::query()->where('active', false)->count())->toBe(1)
        ->and(Port::query()->distinct()->pluck('notes')->sort()->values()->all())
        ->toBe(['Formentera', 'Ibiza', 'Mallorca', 'Menorca'])
        ->and(Vehicle::query()->count())->toBe(5)
        ->and(AbsenceType::query()->where('blocks_assignment', true)->count())->toBe(3)
        ->and(WorkOrderType::query()->where('mode', 'campos')->count())->toBe(3)
        ->and(WorkOrderType::query()->count())->toBe(7);
});

test('seeding twice does not duplicate data', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    expect(User::query()->count())->toBe(8)
        ->and(Port::query()->count())->toBe(20);
});

test('demo users can log in with the documented password', function () {
    $this->seed(DatabaseSeeder::class);

    $this->post(route('login.store'), [
        'email' => 'tecnico@yachtup.test',
        'password' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));
});
