<?php

use App\Models\AbsenceType;
use App\Models\ReportTimeEntry;
use App\Models\User;
use App\Models\Vehicle;
use Inertia\Testing\AssertableInertia as Assert;

test('only admins can open the configuration', function (string $role, int $status) {
    $user = User::factory()->create(['role' => $role]);

    foreach (['configuration.index', 'vehicles.index', 'absence-types.index'] as $route) {
        $this->actingAs($user)->get(route($route))->assertStatus($status);
    }
})->with([
    'admin' => ['admin', 200],
    'office' => ['oficina', 403],
    'technician' => ['tecnico', 403],
]);

test('vehicles are listed with their translated type', function () {
    Vehicle::factory()->create(['name' => 'Renault Trafic', 'type' => 'furgoneta']);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('vehicles.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('configuration/Vehicles')
            ->where('vehicles.data.0.type_label', 'Furgoneta')
            ->has('types', 3));
});

test('a vehicle plate is stored upper-cased and must be unique', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('vehicles.store'), ['name' => 'Berlingo', 'plate' => ' 7390 mbh ', 'type' => 'furgoneta'])
        ->assertSessionHasNoErrors();

    expect(Vehicle::query()->value('plate'))->toBe('7390 MBH');

    $this->actingAs($admin)
        ->post(route('vehicles.store'), ['name' => 'Otra', 'plate' => '7390 MBH', 'type' => 'patinete'])
        ->assertSessionHasErrors([
            'plate' => 'El campo matrícula ya ha sido registrado.',
            'type' => 'El valor seleccionado para tipo no es válido.',
        ]);
});

test('a vehicle can be updated and deleted', function () {
    $admin = User::factory()->admin()->create();
    $vehicle = Vehicle::factory()->create();

    $this->actingAs($admin)
        ->put(route('vehicles.update', $vehicle), ['name' => 'Dacia', 'plate' => $vehicle->plate, 'type' => 'coche'])
        ->assertSessionHasNoErrors();

    expect($vehicle->refresh()->type->value)->toBe('coche');

    $this->actingAs($admin)->delete(route('vehicles.destroy', $vehicle))->assertRedirect();

    expect(Vehicle::query()->count())->toBe(0);
});

test('an absence type needs a valid colour and a unique name', function () {
    $admin = User::factory()->admin()->create();
    AbsenceType::factory()->create(['name' => 'Vacaciones']);

    $this->actingAs($admin)
        ->post(route('absence-types.store'), ['name' => 'Vacaciones', 'color' => 'rojo', 'blocks_assignment' => true])
        ->assertSessionHasErrors(['name', 'color']);

    $this->actingAs($admin)
        ->post(route('absence-types.store'), ['name' => 'Formación', 'color' => '#0891b2', 'blocks_assignment' => false])
        ->assertSessionHasNoErrors();

    expect(AbsenceType::query()->where('name', 'Formación')->value('blocks_assignment'))->toBeFalse();
});

test('an absence type can be updated and deleted', function () {
    $admin = User::factory()->admin()->create();
    $type = AbsenceType::factory()->create();

    $this->actingAs($admin)
        ->put(route('absence-types.update', $type), ['name' => 'Baja médica', 'color' => '#dc2626', 'blocks_assignment' => true])
        ->assertSessionHasNoErrors();

    expect($type->refresh()->blocks_assignment)->toBeTrue();

    $this->actingAs($admin)->delete(route('absence-types.destroy', $type))->assertRedirect();

    expect(AbsenceType::query()->count())->toBe(0);
});

test('a vehicle used in a travel slot can not be deleted', function () {
    $vehicle = Vehicle::factory()->create();
    ReportTimeEntry::factory()->create(['type' => 'desplazamiento', 'vehicle_id' => $vehicle->id, 'is_driver' => true]);

    $this->actingAs(User::factory()->admin()->create())
        ->delete(route('vehicles.destroy', $vehicle))
        ->assertInertiaFlash('toast.message', 'Este vehículo se usa en tramos de partes y no se puede eliminar.');

    expect($vehicle->fresh())->not->toBeNull();
});
