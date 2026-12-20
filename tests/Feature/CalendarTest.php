<?php

use App\Enums\CalendarView;
use App\Enums\WorkOrderStatus;
use App\Models\Absence;
use App\Models\AbsenceType;
use App\Models\Holiday;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderAssignment;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Carbon::setTestNow('2027-05-05 10:00');
});

test('everyone signed in sees the calendar, only the office can plan from it', function (string $role, bool $canPlan) {
    $this->actingAs(User::factory()->create(['role' => $role]))
        ->get(route('calendar.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('calendar/Index')
            ->where('can.plan', $canPlan)
            ->where('board.period.view', 'week')
            ->where('board.period.from', '2027-05-03')
            ->where('board.period.to', '2027-05-09'));
})->with([
    'office' => ['oficina', true],
    'technician' => ['tecnico', false],
]);

test('each view covers its days and moves by its own span', function (string $view, string $from, string $to, string $prev, string $next) {
    $this->actingAs(User::factory()->office()->create())
        ->get(route('calendar.index', ['view' => $view, 'date' => '2027-05-05']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('board.period.from', $from)
            ->where('board.period.to', $to)
            ->where('board.period.prev', $prev)
            ->where('board.period.next', $next));
})->with([
    'day' => ['day', '2027-05-05', '2027-05-05', '2027-05-04', '2027-05-06'],
    'week' => ['week', '2027-05-03', '2027-05-09', '2027-04-28', '2027-05-12'],
    'two weeks' => ['2weeks', '2027-05-03', '2027-05-16', '2027-04-21', '2027-05-19'],
    'month' => ['month', '2027-05-01', '2027-05-31', '2027-04-01', '2027-06-01'],
]);

test('weeks start on monday whatever the language', function () {
    $this->actingAs(User::factory()->office()->create(['locale' => 'en']))
        ->get(route('calendar.index', ['view' => 'week', 'date' => '2027-05-09']))
        ->assertInertia(fn (Assert $page) => $page->where('board.period.from', '2027-05-03'));
});

test('a wrong date falls back to today', function () {
    $this->actingAs(User::factory()->office()->create())
        ->get(route('calendar.index', ['view' => 'day', 'date' => '2027-02-30']))
        ->assertInertia(fn (Assert $page) => $page->where('board.period.date', '2027-05-05'));
});

test('the board shows active technicians with their jobs, absences and holidays', function () {
    $ana = User::factory()->technician()->create(['name' => 'Ana']);
    User::factory()->technician()->inactive()->create();
    $workOrder = WorkOrder::factory()->create(['title' => 'Cambio de reductora']);
    WorkOrderAssignment::factory()->for($workOrder)->for($ana)->on('2027-05-04', '08:00', '12:00')->create();
    Absence::factory()->for($ana)->on('2027-05-06')->create();
    Holiday::factory()->create(['date' => '2027-05-07', 'name' => 'Festa des Moros']);

    $this->actingAs(User::factory()->office()->create())
        ->get(route('calendar.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('board.rows', 1)
            ->has('board.days', 7)
            ->where('board.days.2.is_today', true)
            ->where('board.days.4.holidays', ['Festa des Moros'])
            ->where('board.days.5.is_weekend', true)
            ->where('board.rows.0.cells.2027-05-04.assignments.0.title', 'Cambio de reductora')
            ->where('board.rows.0.cells.2027-05-04.assignments.0.starts_at', '08:00')
            ->where('board.rows.0.cells.2027-05-04.assignments.0.boat', $workOrder->boat->name)
            ->has('board.rows.0.cells.2027-05-06.absences', 1));
});

test('only the office sees why other people are absent', function () {
    $ana = User::factory()->technician()->create(['name' => 'Ana']);
    $toni = User::factory()->technician()->create(['name' => 'Toni']);
    Absence::factory()->for($ana)->on('2027-05-05')->create(['absence_type_id' => AbsenceType::factory()->create(['name' => 'Baja médica'])->id]);
    Absence::factory()->for($toni)->on('2027-05-05')->create(['absence_type_id' => AbsenceType::factory()->create(['name' => 'Vacaciones'])->id]);

    $this->actingAs($toni)
        ->get(route('calendar.index', ['view' => 'day']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('board.rows.0.user.name', 'Ana')
            ->where('board.rows.0.cells.2027-05-05.absences.0.label', 'Ausente')
            ->where('board.rows.1.cells.2027-05-05.absences.0.label', 'Vacaciones'));

    $this->actingAs(User::factory()->office()->create())
        ->get(route('calendar.index', ['view' => 'day']))
        ->assertInertia(fn (Assert $page) => $page->where('board.rows.0.cells.2027-05-05.absences.0.label', 'Baja médica'));
});

test('the day view puts first whoever starts earliest', function () {
    $bea = User::factory()->technician()->create(['name' => 'Bea']);
    $carles = User::factory()->technician()->create(['name' => 'Carles']);
    $dani = User::factory()->technician()->create(['name' => 'Dani']);
    User::factory()->technician()->create(['name' => 'Aina']);
    WorkOrderAssignment::factory()->for($bea)->on('2027-05-05', '10:00', '12:00')->create();
    WorkOrderAssignment::factory()->for($carles)->on('2027-05-05')->create();
    WorkOrderAssignment::factory()->for($dani)->on('2027-05-05', '07:30', '09:00')->create();
    WorkOrderAssignment::factory()->for($dani)->on('2027-05-05', '15:00', '18:00')->create();

    $this->actingAs(User::factory()->office()->create())
        ->get(route('calendar.index', ['view' => 'day']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('board.rows.0.user.name', 'Dani')
            ->where('board.rows.1.user.name', 'Bea')
            ->where('board.rows.2.user.name', 'Carles')
            ->where('board.rows.3.user.name', 'Aina'));
});

test('the office looks up plannable jobs to plan from the calendar', function () {
    WorkOrder::factory()->create(['title' => 'Cambio de ánodos']);
    WorkOrder::factory()->status(WorkOrderStatus::Finished)->create(['title' => 'Cambio de aceite']);

    $this->actingAs(User::factory()->office()->create())
        ->getJson(route('work-orders.lookup', ['q' => 'Cambio']))
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.label', fn (string $label) => str_ends_with($label, 'Cambio de ánodos'));
});

test('the month view ends on the last day of the month', function () {
    [$from, $to] = CalendarView::Month->range(CarbonImmutable::parse('2027-02-14'));

    expect([$from->toDateString(), $to->toDateString()])->toBe(['2027-02-01', '2027-02-28']);
});
