<?php

use App\Enums\TimeEntryType;
use App\Models\Report;
use App\Models\ReportTimeEntry;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\WorkOrderAssignment;
use Illuminate\Support\Carbon;

beforeEach(function () {
    Carbon::setTestNow('2027-03-10 08:00');
    $this->technician = User::factory()->technician()->create();
    $this->report = Report::factory()
        ->forAssignment(WorkOrderAssignment::factory()->for($this->technician)->on('2027-03-10')->create())
        ->create();
    $this->vehicle = Vehicle::factory()->create();
});

test('pressing the next button closes the running slot at that moment', function () {
    $this->actingAs($this->technician)
        ->postJson(route('reports.time-entries.start', $this->report), [
            'type' => 'desplazamiento', 'vehicle_id' => $this->vehicle->id, 'is_driver' => true,
        ])
        ->assertOk()
        ->assertJsonPath('data.time_entries.0.type', 'desplazamiento')
        ->assertJsonPath('data.time_entries.0.ended_at', null);

    Carbon::setTestNow('2027-03-10 08:40');
    $this->actingAs($this->technician)
        ->postJson(route('reports.time-entries.start', $this->report), ['type' => 'trabajo_in_situ'])
        ->assertOk()
        ->assertJsonPath('data.time_entries.0.ended_at', '2027-03-10T08:40')
        ->assertJsonPath('data.time_entries.0.minutes', 40)
        ->assertJsonPath('data.time_entries.1.started_at', '2027-03-10T08:40');

    Carbon::setTestNow('2027-03-10 13:05');
    $this->actingAs($this->technician)
        ->postJson(route('reports.time-entries.stop', $this->report))
        ->assertOk()
        ->assertJsonPath('data.time_entries.1.ended_at', '2027-03-10T13:05');

    expect($this->report->timeEntries()->whereNull('ended_at')->count())->toBe(0)
        ->and($this->report->logs()->count())->toBe(0);
});

test('the phone can send the moment the button was pressed while it was offline', function () {
    Carbon::setTestNow('2027-03-10 10:00');

    $this->actingAs($this->technician)
        ->postJson(route('reports.time-entries.start', $this->report), ['type' => 'trabajo_in_situ', 'at' => '2027-03-10T08:15:30+01:00'])
        ->assertJsonPath('data.time_entries.0.started_at', '2027-03-10T08:15');

    $this->actingAs($this->technician)
        ->postJson(route('reports.time-entries.start', $this->report), ['type' => 'parada_comida', 'at' => '2027-03-10T08:00:00+01:00'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['type' => 'El tramo en marcha empezó más tarde.']);
});

test('a press sent late can not land on a slot already closed, and a bad moment is refused', function () {
    Carbon::setTestNow('2027-03-10 12:00');
    ReportTimeEntry::factory()->for($this->report)->between('2027-03-10 10:00', '2027-03-10 11:00')->create();

    $this->actingAs($this->technician)
        ->postJson(route('reports.time-entries.start', $this->report), ['type' => 'trabajo_in_situ', 'at' => '2027-03-10T10:30:00+01:00'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['type' => 'Se solapa con otro tramo (Trabajo in situ, 10:00–11:00).']);

    $this->actingAs($this->technician)
        ->postJson(route('reports.time-entries.start', $this->report), ['type' => 'trabajo_in_situ', 'at' => '2027-03-10T11:00:00+01:00'])
        ->assertOk();

    $this->actingAs($this->technician)
        ->postJson(route('reports.time-entries.stop', $this->report), ['at' => 'ayer'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('at');
});

test('travel needs the vehicle and whether the technician drives', function () {
    $this->actingAs($this->technician)
        ->postJson(route('reports.time-entries.start', $this->report), ['type' => 'desplazamiento'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'vehicle_id' => 'Elige el vehículo del desplazamiento.',
            'is_driver' => 'Indica si conduces tú.',
        ]);
});

test('the buttons only work on the day of the report', function () {
    Carbon::setTestNow('2027-03-11 09:00');

    $this->actingAs($this->technician)
        ->postJson(route('reports.time-entries.start', $this->report), ['type' => 'trabajo_in_situ'])
        ->assertJsonValidationErrors(['type' => 'Los botones solo funcionan el día del parte. Añade los tramos a mano.']);
});

test('slots added by hand or corrected are logged with who and when', function () {
    Carbon::setTestNow('2027-03-11 09:00');

    $this->actingAs($this->technician)
        ->postJson(route('reports.time-entries.store', $this->report), [
            'type' => 'trabajo_in_situ', 'started_at' => '2027-03-10T09:00', 'ended_at' => '2027-03-10T12:30',
        ])
        ->assertOk()
        ->assertJsonPath('data.time_entries.0.minutes', 210);

    $entry = ReportTimeEntry::query()->sole();
    $office = User::factory()->office()->create();

    $this->actingAs($office)
        ->putJson(route('time-entries.update', $entry), [
            'type' => 'trabajo_in_situ', 'started_at' => '2027-03-10T09:15', 'ended_at' => '2027-03-10T12:30',
        ])
        ->assertOk();

    $log = $this->report->logs()->first();

    expect($this->report->logs()->pluck('action')->all())->toBe(['entry_corrected', 'entry_added'])
        ->and($log->user_id)->toBe($office->id)
        ->and($log->details['before']['started_at'])->toBe('2027-03-10 09:00')
        ->and($log->details['after']['started_at'])->toBe('2027-03-10 09:15');

    $this->actingAs($this->technician)->deleteJson(route('time-entries.destroy', $entry))->assertOk();

    expect(ReportTimeEntry::query()->count())->toBe(0)
        ->and($this->report->logs()->first()->action)->toBe('entry_deleted');
});

test('slots by hand stay on the report day, never in the future and never overlapping', function () {
    ReportTimeEntry::factory()->for($this->report)->between('2027-03-10 07:00', '2027-03-10 07:45')->create();
    $payload = fn (string $from, string $to) => ['type' => 'parada_compra', 'started_at' => $from, 'ended_at' => $to];

    $this->actingAs($this->technician)
        ->postJson(route('reports.time-entries.store', $this->report), $payload('2027-03-09T07:00', '2027-03-09T07:30'))
        ->assertJsonValidationErrors(['started_at' => 'El tramo debe empezar el día del parte.']);
    $this->actingAs($this->technician)
        ->postJson(route('reports.time-entries.store', $this->report), $payload('2027-03-10T07:50', '2027-03-10T09:00'))
        ->assertJsonValidationErrors(['ended_at' => 'El tramo no puede terminar en el futuro.']);
    $this->actingAs($this->technician)
        ->postJson(route('reports.time-entries.store', $this->report), $payload('2027-03-10T07:30', '2027-03-10T07:55'))
        ->assertJsonValidationErrors(['started_at' => 'Se solapa con otro tramo (Trabajo in situ, 07:00–07:45).']);
    $this->actingAs($this->technician)
        ->postJson(route('reports.time-entries.store', $this->report), $payload('2027-03-10T07:45', '2027-03-10T07:55'))
        ->assertOk();
});

test('only the owner edits a draft; the office corrects it until it is signed', function () {
    $other = User::factory()->technician()->create();
    $office = User::factory()->office()->create();
    $start = ['type' => 'trabajo_in_situ'];

    $this->actingAs($other)->postJson(route('reports.time-entries.start', $this->report), $start)->assertForbidden();
    $this->actingAs($office)->postJson(route('reports.time-entries.start', $this->report), $start)->assertOk();

    $this->report->forceFill(['status' => 'enviado'])->save();
    $this->actingAs($this->technician)->postJson(route('reports.time-entries.stop', $this->report))->assertForbidden();
    $this->actingAs($office)->postJson(route('reports.time-entries.stop', $this->report))->assertOk();

    $this->report->forceFill(['status' => 'firmado'])->save();
    $this->actingAs($office)->postJson(route('reports.time-entries.start', $this->report), $start)->assertForbidden();
});

test('the report page shows the slots and the vehicles to choose from', function () {
    ReportTimeEntry::factory()->for($this->report)->create([
        'type' => TimeEntryType::Travel, 'vehicle_id' => $this->vehicle->id, 'is_driver' => false,
        'started_at' => '2027-03-10 07:00', 'ended_at' => '2027-03-10 07:30',
    ]);

    $this->actingAs($this->technician)->get(route('reports.show', $this->report))
        ->assertInertia(fn ($page) => $page
            ->component('reports/Show')
            ->where('report.data.time_entries.0.vehicle', $this->vehicle->name)
            ->where('report.data.can.update', true)
            ->has('vehicles', 1)
            ->has('entryTypes', 4));

    $this->actingAs(User::factory()->technician()->create())->get(route('reports.show', $this->report))->assertForbidden();
});
