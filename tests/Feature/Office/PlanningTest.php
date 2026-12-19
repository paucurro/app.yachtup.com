<?php

use App\Enums\WorkOrderStatus;
use App\Models\Absence;
use App\Models\Holiday;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderAssignment;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->office = User::factory()->office()->create();
    $this->technician = User::factory()->technician()->create(['name' => 'Toni Mas']);
    $this->workOrder = WorkOrder::factory()->create();
});

/**
 * @return array<string, mixed>
 */
function planPayload(array $userIds, array $overrides = []): array
{
    return [
        'user_ids' => $userIds,
        'from' => '2027-05-03',
        'to' => '2027-05-03',
        'weekdays_only' => true,
        'starts_at' => null,
        'ends_at' => null,
        ...$overrides,
    ];
}

test('technicians can not plan jobs', function () {
    $this->actingAs($this->technician)
        ->post(route('work-orders.assignments.store', $this->workOrder), planPayload([$this->technician->id]))
        ->assertForbidden();

    $this->actingAs($this->technician)->getJson(route('planning.check', ['from' => '2027-05-03']))->assertForbidden();
});

test('planning technicians for some days creates one row per technician and weekday', function () {
    $other = User::factory()->technician()->create();

    $this->actingAs($this->office)
        ->post(route('work-orders.assignments.store', $this->workOrder), planPayload(
            [$this->technician->id, $other->id],
            ['from' => '2027-05-06', 'to' => '2027-05-10', 'starts_at' => '08:00', 'ends_at' => '14:00'],
        ))
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('toast.message', '6 días planificados.');

    // Thursday, Friday and Monday: the weekend is skipped.
    expect($this->workOrder->assignments()->where('user_id', $this->technician->id)->get()->map->date->map->toDateString()->all())
        ->toBe(['2027-05-06', '2027-05-07', '2027-05-10'])
        ->and(WorkOrderAssignment::query()->first())
        ->startTime()->toBe('08:00')
        ->endTime()->toBe('14:00')
        ->created_by->toBe($this->office->id);
});

test('a single day chosen is planned even on a weekend, and a range of weekend days only says so', function () {
    // Saturday 8 May 2027, with "skip weekends" left on.
    $this->actingAs($this->office)
        ->post(route('work-orders.assignments.store', $this->workOrder), planPayload([$this->technician->id], ['from' => '2027-05-08', 'to' => '2027-05-08']))
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('toast.message', 'Un día planificado.');

    $this->actingAs($this->office)
        ->post(route('work-orders.assignments.store', $this->workOrder), planPayload([$this->technician->id], ['from' => '2027-05-15', 'to' => '2027-05-16']))
        ->assertSessionHasErrors(['from' => 'Todos los días elegidos son sábado o domingo.']);

    expect($this->workOrder->assignments()->count())->toBe(1);
});

test('the first assignment moves a pending job to planned automatically', function () {
    $this->actingAs($this->office)
        ->post(route('work-orders.assignments.store', $this->workOrder), planPayload([$this->technician->id]));

    $this->actingAs($this->office)
        ->post(route('work-orders.assignments.store', $this->workOrder), planPayload([$this->technician->id], ['from' => '2027-05-04', 'to' => '2027-05-04']));

    expect($this->workOrder->refresh()->status)->toBe(WorkOrderStatus::Planned)
        ->and($this->workOrder->statusChanges()->where('automatic', true)->sole())
        ->to_status->toBe(WorkOrderStatus::Planned)
        ->user_id->toBe($this->office->id);
});

test('days already planned on the job are skipped', function () {
    WorkOrderAssignment::factory()->for($this->workOrder)->for($this->technician)->on('2027-05-03')->create();

    $this->actingAs($this->office)
        ->post(route('work-orders.assignments.store', $this->workOrder), planPayload([$this->technician->id]))
        ->assertInertiaFlash('toast.message', 'Nada nuevo que planificar: esos días ya estaban planificados.');

    expect($this->workOrder->assignments()->count())->toBe(1);
});

test('a blocking absence stops the office from planning', function () {
    Absence::factory()->for($this->technician)->blocking()->on('2027-05-01', '2027-05-10')->create();

    $this->actingAs($this->office)
        ->post(route('work-orders.assignments.store', $this->workOrder), planPayload([$this->technician->id], ['force_reason' => 'Urgente']))
        ->assertSessionHasErrors('user_ids');

    expect(WorkOrderAssignment::query()->count())->toBe(0);
});

test('an admin can plan over a blocking absence with a reason, which is recorded', function () {
    $admin = User::factory()->admin()->create();
    Absence::factory()->for($this->technician)->blocking()->on('2027-05-03')->create();

    $this->actingAs($admin)
        ->post(route('work-orders.assignments.store', $this->workOrder), planPayload([$this->technician->id]))
        ->assertSessionHasErrors(['force_reason' => 'Indica por qué planificas encima de la ausencia.']);

    $this->actingAs($admin)
        ->post(route('work-orders.assignments.store', $this->workOrder), planPayload([$this->technician->id], [
            'to' => '2027-05-04',
            'force_reason' => 'Avería urgente; el técnico ha aceptado.',
        ]))
        ->assertSessionHasNoErrors();

    $assignments = $this->workOrder->assignments()->get();

    expect($assignments)->toHaveCount(2)
        ->and($assignments[0]->forced_reason)->toBe('Avería urgente; el técnico ha aceptado.')
        ->and($assignments[0]->forced_by)->toBe($admin->id)
        // The second day had no absence: nothing was forced.
        ->and($assignments[1]->forced_reason)->toBeNull();
});

test('warnings never stop planning: half days, non-blocking absences, holidays and overlapping hours', function () {
    Absence::factory()->for($this->technician)->blocking()->on('2027-05-03')->create(['half_day' => true]);
    Holiday::factory()->create(['date' => '2027-05-04', 'name' => 'Fiesta local']);
    WorkOrderAssignment::factory()->for($this->technician)->on('2027-05-05', '09:00', '13:00')->create();

    $this->actingAs($this->office)
        ->post(route('work-orders.assignments.store', $this->workOrder), planPayload([$this->technician->id], [
            'to' => '2027-05-05', 'starts_at' => '12:00', 'ends_at' => '15:00',
        ]))
        ->assertSessionHasNoErrors();

    expect($this->workOrder->assignments()->count())->toBe(3);
});

test('the check lists every clash for the chosen technicians and days', function () {
    Absence::factory()->for($this->technician)->warningOnly()->on('2027-05-03')->create();
    Holiday::factory()->create(['date' => '2027-05-04', 'name' => 'Fiesta local']);
    $other = WorkOrderAssignment::factory()->for($this->technician)->on('2027-05-05', '09:00', '13:00')->create();
    WorkOrderAssignment::factory()->for($this->technician)->on('2027-05-06', '13:00', '17:00')->create();

    $response = $this->actingAs($this->office)->getJson(route('planning.check', [
        'user_ids' => [$this->technician->id],
        'from' => '2027-05-03',
        'to' => '2027-05-09',
        'weekdays_only' => 1,
        'starts_at' => '12:00',
        'ends_at' => '13:00',
    ]))->assertOk();

    expect($response->json('days'))->toBe(5)
        ->and(collect($response->json('conflicts'))->map(fn ($conflict) => [$conflict['date'], $conflict['kind'], $conflict['blocking']])->all())
        ->toBe([
            ['2027-05-03', 'absence', false],
            ['2027-05-04', 'holiday', false],
            ['2027-05-05', 'overlap', false],
        ])
        ->and($response->json('conflicts.2.message'))->toBe("Toni Mas ya tiene {$other->workOrder->code} de 09:00 a 13:00 el mié 5 may.");
});

test('an assignment can be moved to another technician and day', function () {
    $assignment = WorkOrderAssignment::factory()->for($this->workOrder)->for($this->technician)->on('2027-05-03')->create();
    $other = User::factory()->technician()->create();

    $this->actingAs($this->office)
        ->put(route('assignments.update', $assignment), ['user_id' => $other->id, 'date' => '2027-05-07', 'starts_at' => '10:00', 'ends_at' => '12:00'])
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('toast.message', 'Planificación actualizada.');

    expect($assignment->refresh())
        ->user_id->toBe($other->id)
        ->date->toDateString()->toBe('2027-05-07')
        ->startTime()->toBe('10:00');
});

test('an assignment can not be moved onto a blocking absence nor duplicate another one', function () {
    $assignment = WorkOrderAssignment::factory()->for($this->workOrder)->for($this->technician)->on('2027-05-03')->create();
    WorkOrderAssignment::factory()->for($this->workOrder)->for($this->technician)->on('2027-05-04')->create();
    Absence::factory()->for($this->technician)->blocking()->on('2027-05-10')->create();

    $this->actingAs($this->office)
        ->put(route('assignments.update', $assignment), ['user_id' => $this->technician->id, 'date' => '2027-05-04'])
        ->assertSessionHasErrors(['user_id' => 'Ese técnico ya está en este trabajo ese día.']);

    $this->actingAs($this->office)
        ->put(route('assignments.update', $assignment), ['user_id' => $this->technician->id, 'date' => '2027-05-10'])
        ->assertSessionHasErrors('user_id');

    expect($assignment->refresh()->date->toDateString())->toBe('2027-05-03');
});

test('a technician can be removed from a day', function () {
    $assignment = WorkOrderAssignment::factory()->for($this->workOrder)->for($this->technician)->create();

    $this->actingAs($this->office)->delete(route('assignments.destroy', $assignment))->assertRedirect();

    expect(WorkOrderAssignment::query()->count())->toBe(0);
});

test('a finished job can no longer be planned', function () {
    $finished = WorkOrder::factory()->status(WorkOrderStatus::Finished)->create();

    $this->actingAs($this->office)
        ->post(route('work-orders.assignments.store', $finished), planPayload([$this->technician->id]))
        ->assertForbidden();
});

test('only active technicians can be planned and the span is limited', function () {
    $inactive = User::factory()->technician()->inactive()->create();

    $this->actingAs($this->office)
        ->post(route('work-orders.assignments.store', $this->workOrder), planPayload([$inactive->id, $this->office->id], ['to' => '2027-08-30']))
        ->assertSessionHasErrors(['user_ids.0', 'user_ids.1', 'to' => 'Planifica como máximo 62 días a la vez.']);
});

test('the job page lists its planning', function () {
    WorkOrderAssignment::factory()->for($this->workOrder)->for($this->technician)->on('2027-05-03', '08:00', '12:00')->create();

    $this->actingAs($this->office)
        ->get(route('work-orders.show', $this->workOrder))
        ->assertInertia(fn (Assert $page) => $page
            ->where('workOrder.data.assignments.0.user.name', 'Toni Mas')
            ->where('workOrder.data.assignments.0.starts_at', '08:00')
            ->where('can.plan', true)
            ->where('can.force', false)
            ->has('technicians', 1));
});
