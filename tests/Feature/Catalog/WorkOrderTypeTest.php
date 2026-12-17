<?php

use App\Enums\WorkOrderTypeMode;
use App\Models\User;
use App\Models\WorkOrderType;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function jobTypePayload(array $overrides = []): array
{
    return [
        'name' => 'Mantenimiento de motor',
        'color' => '#2563eb',
        'mode' => 'campos',
        'active' => true,
        'fields' => [
            ['key' => null, 'label' => 'Horas de motor', 'type' => 'numero', 'required' => true, 'options' => []],
            ['key' => null, 'label' => 'Ánodos', 'type' => 'selector', 'required' => false, 'options' => ['Correctos', '', ' Sustituidos ']],
            ['key' => null, 'label' => 'Cambio de aceite', 'type' => 'casilla', 'required' => false, 'options' => ['ignored']],
        ],
        ...$overrides,
    ];
}

test('only admins manage job types', function () {
    $type = WorkOrderType::factory()->create();

    foreach ([User::factory()->office()->create(), User::factory()->technician()->create()] as $user) {
        $this->actingAs($user)->get(route('work-order-types.index'))->assertForbidden();
        $this->actingAs($user)->post(route('work-order-types.store'), jobTypePayload())->assertForbidden();
        $this->actingAs($user)->delete(route('work-order-types.destroy', $type))->assertForbidden();
    }

    $this->actingAs($this->admin)
        ->get(route('work-order-types.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('configuration/work-order-types/Index')
            ->has('workOrderTypes.data', 1));
});

test('a job type is created with its report fields', function () {
    $this->actingAs($this->admin)
        ->post(route('work-order-types.store'), jobTypePayload())
        ->assertRedirect(route('work-order-types.index'))
        ->assertInertiaFlash('toast.message', 'Tipo de trabajo creado.');

    $type = WorkOrderType::query()->sole();

    expect($type->mode)->toBe(WorkOrderTypeMode::Fields)
        ->and($type->fields_schema)->toBe([
            ['key' => 'horas_de_motor', 'label' => 'Horas de motor', 'type' => 'numero', 'required' => true],
            ['key' => 'anodos', 'label' => 'Ánodos', 'type' => 'selector', 'required' => false, 'options' => ['Correctos', 'Sustituidos']],
            ['key' => 'cambio_de_aceite', 'label' => 'Cambio de aceite', 'type' => 'casilla', 'required' => false],
        ]);
});

test('renaming a field keeps its key and new fields never reuse one', function () {
    $type = WorkOrderType::factory()->withFields()->create();

    $this->actingAs($this->admin)
        ->put(route('work-order-types.update', $type), jobTypePayload([
            'name' => $type->name,
            'fields' => [
                ['key' => 'estado_anodos', 'label' => 'Estado de ánodos y hélice', 'type' => 'selector', 'required' => true, 'options' => ['Bien', 'Mal']],
                ['key' => 'horas_motor', 'label' => 'Horas motor', 'type' => 'numero', 'required' => true],
                ['key' => 'invented_key', 'label' => 'Horas motor (2)', 'type' => 'numero', 'required' => false],
            ],
        ]))
        ->assertRedirect(route('work-order-types.index'));

    expect(array_column($type->refresh()->fields_schema, 'key'))
        ->toBe(['estado_anodos', 'horas_motor', 'horas_motor_2']);
});

test('switching to free text drops the fields', function () {
    $type = WorkOrderType::factory()->withFields()->create();

    $this->actingAs($this->admin)
        ->put(route('work-order-types.update', $type), jobTypePayload([
            'name' => $type->name,
            'mode' => 'texto_libre',
            'fields' => [['label' => '', 'type' => 'nope']],
        ]))
        ->assertSessionHasNoErrors();

    expect($type->refresh()->mode)->toBe(WorkOrderTypeMode::FreeText)
        ->and($type->fields_schema)->toBeNull();
});

test('the report form is validated with clear messages', function () {
    $this->actingAs($this->admin)
        ->post(route('work-order-types.store'), jobTypePayload(['fields' => []]))
        ->assertSessionHasErrors(['fields' => 'Añade al menos un campo o elige texto libre.']);

    $this->actingAs($this->admin)
        ->post(route('work-order-types.store'), jobTypePayload([
            'fields' => [
                ['label' => 'Estado', 'type' => 'selector', 'required' => true, 'options' => ['Bien', '']],
                ['label' => 'estado', 'type' => 'texto', 'required' => false],
                ['label' => 'Color', 'type' => 'selector', 'required' => false, 'options' => ['Rojo', 'rojo']],
                ['label' => 'Otro', 'type' => 'fecha', 'required' => false],
            ],
        ]))
        ->assertSessionHasErrors([
            'fields.0.options' => 'Un selector necesita al menos dos opciones.',
            'fields.1.label' => 'Hay dos campos con el mismo nombre.',
            'fields.2.options.1' => 'Hay una opción repetida.',
            'fields.3.type',
        ]);

    expect(WorkOrderType::query()->count())->toBe(0);
});

test('the editor receives the type with its options', function () {
    $type = WorkOrderType::factory()->withFields()->create();

    $this->actingAs($this->admin)
        ->get(route('work-order-types.edit', $type))
        ->assertInertia(fn (Assert $page) => $page
            ->component('configuration/work-order-types/Edit')
            ->where('workOrderType.data.mode', 'campos')
            ->has('workOrderType.data.fields_schema', 2)
            ->has('fieldTypes', 4)
            ->where('modes.1.value', 'texto_libre'));
});

test('a job type can be deleted', function () {
    $type = WorkOrderType::factory()->create();

    $this->actingAs($this->admin)
        ->delete(route('work-order-types.destroy', $type))
        ->assertRedirect(route('work-order-types.index'));

    expect(WorkOrderType::query()->count())->toBe(0);
});
