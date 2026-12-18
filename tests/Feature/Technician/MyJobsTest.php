<?php

use App\Enums\WorkOrderStatus;
use App\Models\Report;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderAssignment;
use App\Models\WorkOrderType;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Carbon::setTestNow('2027-03-10 08:00');
    $this->technician = User::factory()->technician()->create();
});

function planFor(User $technician, string $date, array $workOrder = [], ?string $startsAt = null): WorkOrderAssignment
{
    return WorkOrderAssignment::factory()
        ->for(WorkOrder::factory()->state([
            'status' => WorkOrderStatus::Planned,
            'work_order_type_id' => WorkOrderType::query()->value('id') ?? WorkOrderType::factory(),
            ...$workOrder,
        ]))
        ->for($technician)
        ->on($date, $startsAt)
        ->create();
}

test('my jobs lists today by time, the next days and the reports left to finish', function () {
    $noTime = planFor($this->technician, '2027-03-10');
    $early = planFor($this->technician, '2027-03-10', startsAt: '08:30');
    $tomorrow = planFor($this->technician, '2027-03-11');
    planFor($this->technician, '2027-04-30');
    $forgotten = planFor($this->technician, '2027-03-08');
    $draft = planFor($this->technician, '2027-03-09');
    Report::factory()->forAssignment($draft)->create();
    $signed = planFor($this->technician, '2027-03-05');
    Report::factory()->forAssignment($signed)->signed()->create();
    planFor($this->technician, '2027-03-04', ['status' => WorkOrderStatus::Finished]);
    planFor(User::factory()->technician()->create(), '2027-03-10');

    $this->actingAs($this->technician)->get(route('my-jobs.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('my-jobs/Index')
            ->where('today.data.0.id', $early->id)
            ->where('today.data.1.id', $noTime->id)
            ->has('today.data', 2)
            ->has('upcoming.data', 1)
            ->where('upcoming.data.0.id', $tomorrow->id)
            ->has('pending.data', 2)
            ->where('pending.data.0.id', $draft->id)
            ->where('pending.data.0.report.status.value', 'borrador')
            ->where('pending.data.1.id', $forgotten->id)
            ->where('pending.data.1.report', null));
});

test('technicians see the details of their own assignments only', function () {
    $mine = planFor($this->technician, '2027-03-10');
    $mine->workOrder->materials()->create(['position' => 0, 'quantity' => 2, 'description' => 'Filtro de gasoil']);
    $partner = User::factory()->technician()->create(['name' => 'Joan Ferrer']);
    WorkOrderAssignment::factory()->for($mine->workOrder)->for($partner)->on('2027-03-10')->create();

    $this->actingAs($this->technician)->get(route('my-jobs.show', $mine))
        ->assertInertia(fn (Assert $page) => $page
            ->component('my-jobs/Show')
            ->where('assignment.data.work_order.materials.0.description', 'Filtro de gasoil')
            ->where('assignment.data.can_open_report', true)
            ->where('teammates', ['Joan Ferrer']));

    $theirs = planFor($partner, '2027-03-10');
    $this->actingAs($this->technician)->get(route('my-jobs.show', $theirs))->assertForbidden();
});

test('starting the report creates it once and moves the planned job to in progress', function () {
    $assignment = planFor($this->technician, '2027-03-10');

    $this->actingAs($this->technician)->post(route('my-jobs.report', $assignment))
        ->assertRedirect(route('reports.show', Report::query()->firstOrFail()));
    $this->actingAs($this->technician)->post(route('my-jobs.report', $assignment));

    $report = Report::query()->sole();
    $workOrder = $assignment->workOrder->fresh();

    expect($report->user_id)->toBe($this->technician->id)
        ->and($report->date->toDateString())->toBe('2027-03-10')
        ->and($report->logs()->pluck('action')->all())->toBe(['opened'])
        ->and($workOrder->status)->toBe(WorkOrderStatus::InProgress)
        ->and($workOrder->statusChanges()->latest('id')->first()->automatic)->toBeTrue();
});

test('a report can not be started before the planned day, by someone else or on a closed job', function () {
    $tomorrow = planFor($this->technician, '2027-03-11');
    $finished = planFor($this->technician, '2027-03-09', ['status' => WorkOrderStatus::Finished]);
    $someoneElse = planFor(User::factory()->technician()->create(), '2027-03-10');

    $this->actingAs($this->technician)->post(route('my-jobs.report', $tomorrow))->assertForbidden();
    $this->actingAs($this->technician)->post(route('my-jobs.report', $finished))->assertForbidden();
    $this->actingAs($this->technician)->post(route('my-jobs.report', $someoneElse))->assertForbidden();

    expect(Report::query()->count())->toBe(0);
});

test('the office can not move or remove an assignment once its report is started', function () {
    $assignment = planFor($this->technician, '2027-03-10');
    Report::factory()->forAssignment($assignment)->create();
    $office = User::factory()->office()->create();

    $this->actingAs($office)->delete(route('assignments.destroy', $assignment))->assertForbidden();
    $this->actingAs($office)->put(route('assignments.update', $assignment), [
        'user_id' => $this->technician->id,
        'date' => '2027-03-12',
    ])->assertForbidden();
});

test('the home page shows the technician their jobs of the day', function () {
    $today = planFor($this->technician, '2027-03-10');
    planFor($this->technician, '2027-03-11');

    $this->actingAs($this->technician)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('todayJobs.data', 1)
            ->where('todayJobs.data.0.id', $today->id));

    $this->actingAs(User::factory()->office()->create())->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('todayJobs', null));
});
