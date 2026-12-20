<?php

use App\Enums\ReportStatus;
use App\Enums\WorkOrderStatus;
use App\Models\Absence;
use App\Models\AbsenceType;
use App\Models\Boat;
use App\Models\Client;
use App\Models\DisplayScreen;
use App\Models\Holiday;
use App\Models\Port;
use App\Models\Report;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\WorkOrder;
use App\Models\WorkOrderAssignment;
use App\Models\WorkOrderType;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Carbon;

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
        ->and(WorkOrderType::query()->where('mode', 'campos')->count())->toBe(9)
        ->and(WorkOrderType::query()->count())->toBe(11);
});

test('seeding twice does not duplicate data', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    expect(User::query()->count())->toBe(8)
        ->and(Port::query()->count())->toBe(20)
        ->and(Client::query()->count())->toBe(10)
        ->and(Boat::query()->count())->toBe(30)
        ->and(Boat::query()->whereNull('tech_sheet')->count())->toBe(0)
        ->and(WorkOrder::query()->count())->toBe(8)
        ->and(WorkOrderAssignment::query()->count())->toBeGreaterThan(5)
        ->and(Absence::query()->count())->toBe(2)
        ->and(DisplayScreen::query()->count())->toBe(1)
        ->and(Holiday::query()->count())->toBe(14);
});

test('the demo jobs are consecutive and keep their status history', function () {
    Carbon::setTestNow('2027-03-10 12:00');
    $this->seed(DatabaseSeeder::class);

    $paid = WorkOrder::query()->where('status', WorkOrderStatus::Paid)->sole();

    expect(WorkOrder::query()->orderBy('sequence')->pluck('sequence')->all())->toBe(range(1, 8))
        ->and($paid->statusChanges()->count())->toBe(6)
        ->and(WorkOrder::query()->where('status', WorkOrderStatus::Pending)->count())->toBe(2)
        ->and(WorkOrder::query()->where('status', WorkOrderStatus::Planned)->count())->toBe(3)
        ->and(WorkOrder::query()->where('status', WorkOrderStatus::InProgress)->count())->toBe(1)
        ->and(Report::query()->where('status', ReportStatus::Submitted)->count())->toBe(1)
        ->and(Report::query()->sole()->timeEntries()->count())->toBe(3);
});

test('at weekends the demo week is the next one and the sent report stays on friday', function () {
    Carbon::setTestNow('2027-03-14 10:00');
    $this->seed(DatabaseSeeder::class);

    expect(WorkOrderAssignment::query()->whereHas('report')->sole()->date->toDateString())->toBe('2027-03-12')
        ->and(WorkOrderAssignment::query()->whereDoesntHave('report')->min('date'))->toStartWith('2027-03-15');
});

test('demo users can log in with the documented password', function () {
    $this->seed(DatabaseSeeder::class);

    $this->post(route('login.store'), [
        'email' => 'tecnico@yachtup.test',
        'password' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));
});
