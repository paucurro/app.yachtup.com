<?php

use App\Enums\WorkOrderTypeMode;
use App\Models\Attachment;
use App\Models\Report;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderAssignment;
use App\Models\WorkOrderType;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Carbon::setTestNow('2027-03-10 08:00');
    $this->technician = User::factory()->technician()->create();
    $type = WorkOrderType::factory()->create([
        'mode' => WorkOrderTypeMode::Fields,
        'fields_schema' => [
            ['key' => 'horas_motor', 'label' => 'Horas de motor', 'type' => 'numero', 'required' => true],
            ['key' => 'estado_anodos', 'label' => 'Estado de los ánodos', 'type' => 'selector', 'required' => false, 'options' => ['Bien', 'Cambiar']],
            ['key' => 'prueba_mar', 'label' => 'Prueba de mar hecha', 'type' => 'casilla', 'required' => true],
        ],
    ]);
    $this->workOrder = WorkOrder::factory()->for($type, 'type')->create();
    $this->filter = $this->workOrder->materials()->create(['position' => 0, 'quantity' => 2, 'description' => 'Filtro de aceite']);
    $this->report = Report::factory()
        ->forAssignment(WorkOrderAssignment::factory()->for($this->workOrder)->for($this->technician)->on('2027-03-10')->create())
        ->create();
});

test('the autosave keeps the answers of the form with their type and nothing else', function () {
    $this->actingAs($this->technician)
        ->putJson(route('reports.update', $this->report), [
            'answers' => ['horas_motor' => '1250.5', 'estado_anodos' => 'Cambiar', 'prueba_mar' => false, 'inventado' => 'x'],
            'free_text' => '  Se cambia el rodete de la bomba.  ',
        ])
        ->assertOk()
        ->assertJsonPath('data.answers.horas_motor', 1250.5)
        ->assertJsonPath('data.free_text', 'Se cambia el rodete de la bomba.');

    expect($this->report->fresh()->answers)->toBe(['horas_motor' => 1250.5, 'estado_anodos' => 'Cambiar', 'prueba_mar' => false]);
});

test('drafts accept empty required fields but not wrong values', function () {
    $this->actingAs($this->technician)
        ->putJson(route('reports.update', $this->report), ['answers' => ['horas_motor' => null]])
        ->assertOk();

    $this->actingAs($this->technician)
        ->putJson(route('reports.update', $this->report), ['answers' => ['horas_motor' => 'muchas', 'estado_anodos' => 'Regular']])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['answers.horas_motor', 'answers.estado_anodos']);
});

test('materials used are saved: the planned ones confirmed and new ones, ten of each at most', function () {
    $this->actingAs($this->technician)
        ->putJson(route('reports.update', $this->report), ['materials' => [
            ['origin' => 'previsto', 'work_order_material_id' => $this->filter->id, 'quantity' => 1, 'description' => 'Filtro de aceite'],
            ['origin' => 'nuevo', 'quantity' => 3, 'description' => 'Brida inox'],
            ['origin' => 'nuevo', 'quantity' => 1.5, 'description' => 'Manguera 19 mm (m)'],
        ]])
        ->assertOk()
        ->assertJsonPath('data.materials.0.work_order_material_id', $this->filter->id)
        ->assertJsonPath('data.materials.0.quantity', 1)
        ->assertJsonPath('data.materials.2.description', 'Manguera 19 mm (m)');

    $other = WorkOrder::factory()->create()->materials()->create(['position' => 0, 'quantity' => 1, 'description' => 'Otro']);
    $this->actingAs($this->technician)
        ->putJson(route('reports.update', $this->report), ['materials' => [
            ['origin' => 'previsto', 'work_order_material_id' => $other->id, 'quantity' => 1, 'description' => 'Otro'],
        ]])
        ->assertJsonValidationErrors(['materials.0.work_order_material_id']);

    $this->actingAs($this->technician)
        ->putJson(route('reports.update', $this->report), [
            'materials' => array_fill(0, 11, ['origin' => 'nuevo', 'quantity' => 1, 'description' => 'Tornillo']),
        ])
        ->assertJsonValidationErrors(['materials' => 'Como máximo 10 materiales de cada tipo.']);

    expect($this->report->materials()->count())->toBe(3);
});

test('the technician uploads photos to their report and nobody else sees them', function () {
    Storage::fake('local');

    $this->actingAs($this->technician)->post(route('reports.attachments.store', $this->report), [
        'files' => [UploadedFile::fake()->image('antes.jpg'), UploadedFile::fake()->image('despues.jpg')],
    ])->assertSessionHasNoErrors();

    $photo = $this->report->attachments()->firstOrFail();

    $this->actingAs($this->technician)->get(route('attachments.show', $photo))->assertOk();
    $this->actingAs(User::factory()->office()->create())->get(route('attachments.show', $photo))->assertOk();
    $this->actingAs(User::factory()->technician()->create())->get(route('attachments.show', $photo))->assertForbidden();

    $this->actingAs($this->technician)->delete(route('attachments.destroy', $photo))->assertRedirect();
    expect(Attachment::query()->count())->toBe(1);

    $this->report->forceFill(['status' => 'enviado'])->save();
    $this->actingAs($this->technician)->post(route('reports.attachments.store', $this->report), [
        'files' => [UploadedFile::fake()->image('tarde.jpg')],
    ])->assertForbidden();
});
