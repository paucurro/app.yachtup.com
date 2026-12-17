<?php

use App\Models\Port;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->office = User::factory()->office()->create();
});

test('office staff can list and search ports', function () {
    Port::factory()->create(['name' => 'Port Adriano', 'locality' => 'Calvià']);
    Port::factory()->create(['name' => 'Marina Ibiza', 'locality' => 'Eivissa']);

    $this->actingAs($this->office)
        ->get(route('ports.index', ['search' => 'Calvià']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('ports/Index')
            ->has('ports.data', 1)
            ->where('ports.data.0.name', 'Port Adriano')
            ->where('filters.search', 'Calvià')
            ->has('ports.meta.total'));
});

test('technicians can not manage ports', function () {
    $technician = User::factory()->technician()->create();
    $port = Port::factory()->create();

    $this->actingAs($technician)->get(route('ports.index'))->assertForbidden();
    $this->actingAs($technician)->post(route('ports.store'), ['name' => 'X', 'locality' => 'Y'])->assertForbidden();
    $this->actingAs($technician)->delete(route('ports.destroy', $port))->assertForbidden();
});

test('a port can be created', function () {
    $this->actingAs($this->office)
        ->from(route('ports.index'))
        ->post(route('ports.store'), [
            'name' => 'Port de Sóller',
            'locality' => 'Sóller',
            'notes' => 'Mallorca',
        ])
        ->assertRedirect(route('ports.index'))
        ->assertInertiaFlash('toast.message', 'Puerto creado.');

    expect(Port::query()->where('name', 'Port de Sóller')->exists())->toBeTrue();
});

test('port names must be unique and are validated in spanish', function () {
    Port::factory()->create(['name' => 'Alcudiamar']);

    $this->actingAs($this->office)
        ->post(route('ports.store'), ['name' => 'Alcudiamar', 'locality' => ''])
        ->assertSessionHasErrors([
            'name' => 'El campo nombre ya ha sido registrado.',
            'locality' => 'El campo localidad es obligatorio.',
        ]);
});

test('fields are validated live through precognition without saving', function () {
    $this->actingAs($this->office)
        ->withHeaders(['Precognition' => 'true', 'Precognition-Validate-Only' => 'name'])
        ->postJson(route('ports.store'), ['name' => ''])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name'])
        ->assertJsonMissingValidationErrors(['locality']);

    $this->actingAs($this->office)
        ->withHeaders(['Precognition' => 'true'])
        ->postJson(route('ports.store'), ['name' => 'Nou port', 'locality' => 'Palma'])
        ->assertNoContent();

    expect(Port::query()->count())->toBe(0);
});

test('a port can be updated keeping its own name', function () {
    $port = Port::factory()->create(['name' => 'Club de Mar']);

    $this->actingAs($this->office)
        ->put(route('ports.update', $port), ['name' => 'Club de Mar', 'locality' => 'Palma', 'notes' => ''])
        ->assertSessionHasNoErrors();

    expect($port->refresh()->locality)->toBe('Palma')
        ->and($port->notes)->toBeNull();
});

test('a port can be deleted', function () {
    $port = Port::factory()->create();

    $this->actingAs($this->office)->delete(route('ports.destroy', $port))->assertRedirect();

    expect(Port::query()->find($port->id))->toBeNull();
});

test('missing pages show the translated error page', function () {
    $this->actingAs($this->office)
        ->get('/no-existe')
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page
            ->component('ErrorPage')
            ->where('status', 404));
});
