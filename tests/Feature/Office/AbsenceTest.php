<?php

use App\Enums\WorkOrderStatus;
use App\Models\Absence;
use App\Models\AbsenceType;
use App\Models\Report;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderAssignment;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->office = User::factory()->office()->create();
    $this->technician = User::factory()->technician()->create();
    $this->type = AbsenceType::factory()->create(['name' => 'Vacaciones', 'blocks_assignment' => true]);
});

/**
 * @return array<string, mixed>
 */
function absencePayload(User $technician, AbsenceType $type, array $overrides = []): array
{
    return [
        'user_id' => $technician->id,
        'absence_type_id' => $type->id,
        'starts_on' => '2027-08-02',
        'ends_on' => '2027-08-13',
        'half_day' => false,
        'notes' => null,
        ...$overrides,
    ];
}

test('technicians can not manage absences', function () {
    $this->actingAs($this->technician)->get(route('absences.index'))->assertForbidden();
    $this->actingAs($this->technician)
        ->post(route('absences.store'), absencePayload($this->technician, $this->type))
        ->assertForbidden();
});

test('the office records an absence for a technician', function () {
    $this->actingAs($this->office)
        ->post(route('absences.store'), absencePayload($this->technician, $this->type))
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('toast.message', 'Ausencia registrada.');

    $absence = Absence::query()->sole();

    expect($absence->days())->toBe(12)
        ->and($absence->created_by)->toBe($this->office->id);
});

test('an absence needs an active technician and an end after its start', function () {
    $inactive = User::factory()->technician()->inactive()->create();

    $this->actingAs($this->office)
        ->post(route('absences.store'), absencePayload($inactive, $this->type, ['ends_on' => '2027-08-01']))
        ->assertSessionHasErrors(['user_id' => 'Elige un técnico activo.', 'ends_on']);

    $this->actingAs($this->office)
        ->post(route('absences.store'), absencePayload($this->office, $this->type))
        ->assertSessionHasErrors('user_id');
});

test('a half day covers a single day and does not block planning', function () {
    $this->actingAs($this->office)
        ->post(route('absences.store'), absencePayload($this->technician, $this->type, ['half_day' => true]))
        ->assertSessionHasNoErrors();

    $absence = Absence::query()->with('type')->sole();

    expect($absence->ends_on->toDateString())->toBe('2027-08-02')
        ->and($absence->blocksAssignment())->toBeFalse();
});

test('two absences of the same technician can not overlap', function () {
    Absence::factory()->for($this->technician)->on('2027-08-10', '2027-08-20')->create();

    $this->actingAs($this->office)
        ->post(route('absences.store'), absencePayload($this->technician, $this->type))
        ->assertSessionHasErrors(['starts_on' => 'El técnico ya tiene una ausencia esos días.']);

    $other = User::factory()->technician()->create();

    $this->actingAs($this->office)
        ->post(route('absences.store'), absencePayload($other, $this->type))
        ->assertSessionHasNoErrors();
});

test('an absence can be moved without clashing with itself, and deleted', function () {
    $absence = Absence::factory()->for($this->technician)->for($this->type, 'type')->on('2027-08-02', '2027-08-13')->create();

    $this->actingAs($this->office)
        ->put(route('absences.update', $absence), absencePayload($this->technician, $this->type, ['ends_on' => '2027-08-06']))
        ->assertSessionHasNoErrors();

    expect($absence->refresh()->days())->toBe(5);

    $this->actingAs($this->office)->delete(route('absences.destroy', $absence))->assertRedirect();

    expect(Absence::query()->count())->toBe(0);
});

test('the list shows current and upcoming absences by default', function () {
    Carbon::setTestNow('2027-06-15');
    Absence::factory()->for($this->technician)->on('2027-06-01', '2027-06-05')->create();
    Absence::factory()->for($this->technician)->on('2027-06-14', '2027-06-16')->create(['notes' => 'Curso PRL']);

    $this->actingAs($this->office)
        ->get(route('absences.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('absences/Index')
            ->has('absences.data', 1)
            ->where('absences.data.0.notes', 'Curso PRL')
            ->has('technicians', 1));

    $this->actingAs($this->office)
        ->get(route('absences.index', ['period' => 'past']))
        ->assertInertia(fn (Assert $page) => $page->has('absences.data', 1)->where('absences.data.0.days', 5));
});

test('an absence type in use can not be deleted', function () {
    Absence::factory()->for($this->type, 'type')->create();

    $this->actingAs(User::factory()->admin()->create())
        ->delete(route('absence-types.destroy', $this->type))
        ->assertInertiaFlash('toast.message', 'Este tipo de ausencia está en uso y no se puede eliminar.');

    expect($this->type->fresh())->not->toBeNull();
});

test('an absence over planned jobs leads to them so they can be moved', function () {
    $planned = WorkOrderAssignment::factory()->for($this->technician)->on('2027-08-03')->create();
    WorkOrderAssignment::factory()->for($this->technician)->on('2027-08-20')->create();
    $finished = WorkOrder::factory()->status(WorkOrderStatus::Finished)->create();
    WorkOrderAssignment::factory()->for($finished)->for($this->technician)->on('2027-08-04')->create();

    $this->actingAs($this->office)
        ->post(route('absences.store'), absencePayload($this->technician, $this->type))
        ->assertRedirect(route('absences.show', Absence::query()->sole()))
        ->assertInertiaFlash('toast.message', 'El técnico tiene un trabajo planificado esos días. Reasígnalo o aplázalo.');

    $this->actingAs($this->office)
        ->get(route('absences.show', Absence::query()->sole()))
        ->assertInertia(fn (Assert $page) => $page
            ->component('absences/Show')
            ->has('affected.data', 1)
            ->where('affected.data.0.id', $planned->id)
            ->where('affected.data.0.work_order.code', $planned->workOrder->code));

    $this->actingAs($this->office)
        ->get(route('absences.index'))
        ->assertInertia(fn (Assert $page) => $page->where('absences.data.0.affected_count', 1));
});

test('a day with a report is shown as fixed among the affected jobs', function () {
    $assignment = WorkOrderAssignment::factory()->for($this->technician)->on('2027-08-03')->create();
    Report::factory()->forAssignment($assignment)->create();
    $absence = Absence::factory()->for($this->technician)->for($this->type, 'type')
        ->create(['starts_on' => '2027-08-03', 'ends_on' => '2027-08-07']);

    $this->actingAs($this->office)
        ->get(route('absences.show', $absence))
        ->assertInertia(fn (Assert $page) => $page->where('affected.data.0.has_report', true));

    $this->actingAs($this->office)
        ->get(route('work-orders.show', $assignment->workOrder))
        ->assertInertia(fn (Assert $page) => $page->where('workOrder.data.assignments.0.has_report', true));
});
