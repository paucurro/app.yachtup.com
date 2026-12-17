<?php

use App\Models\Boat;
use App\Models\Client;
use App\Models\Port;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->office = User::factory()->office()->create();
});

test('technicians can not see boats', function () {
    $boat = Boat::factory()->create();
    $technician = User::factory()->technician()->create();

    $this->actingAs($technician)->get(route('boats.index'))->assertForbidden();
    $this->actingAs($technician)->get(route('boats.show', $boat))->assertForbidden();
    $this->actingAs($technician)->get(route('clients.lookup'))->assertForbidden();
});

test('boats can be searched by client name and filtered by port', function () {
    $soller = Port::factory()->create(['name' => 'Port de Sóller']);
    $client = Client::factory()->create(['name' => 'Hans Müller']);
    Boat::factory()->for($client)->create(['name' => 'Seeadler', 'port_id' => $soller->id]);
    Boat::factory()->for($client)->create(['name' => 'Möwe', 'port_id' => null]);
    Boat::factory()->create(['name' => 'Tramuntana', 'port_id' => $soller->id]);

    $this->actingAs($this->office)
        ->get(route('boats.index', ['search' => 'Müller', 'port' => $soller->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->component('boats/Index')
            ->has('boats.data', 1)
            ->where('boats.data.0.name', 'Seeadler')
            ->where('boats.data.0.client.name', 'Hans Müller')
            ->where('boats.data.0.port.name', 'Port de Sóller')
            ->where('filters.port', (string) $soller->id));
});

test('a boat is created with its technical sheet', function () {
    $client = Client::factory()->create();
    $port = Port::factory()->create();

    $response = $this->actingAs($this->office)->post(route('boats.store'), [
        'client_id' => $client->id,
        'name' => 'Es Vedrà',
        'model' => 'Princess V58',
        'port_id' => $port->id,
        'pontoon' => 'B',
        'berth' => '14',
        'tech_sheet' => [
            'engine_oil_liters' => '22.5',
            'engine_oil_type' => '15W-40',
            'filters' => [['name' => 'Filtro de aceite', 'reference' => 'MTU 0031845301']],
            'materials' => '',
        ],
    ]);

    $boat = Boat::query()->firstOrFail();

    $response->assertRedirect(route('boats.show', $boat));

    expect($boat->tech_sheet)->toBe([
        'engine_oil_liters' => 22.5,
        'engine_oil_type' => '15W-40',
        'filters' => [['name' => 'Filtro de aceite', 'reference' => 'MTU 0031845301']],
    ]);
});

test('an empty technical sheet is stored as null', function () {
    $boat = Boat::factory()->create(['tech_sheet' => ['engine_oil_type' => '10W-40']]);

    $this->actingAs($this->office)
        ->put(route('boats.update', $boat), [
            'client_id' => $boat->client_id,
            'name' => $boat->name,
            'tech_sheet' => ['engine_oil_liters' => '', 'engine_oil_type' => '', 'filters' => [], 'materials' => ''],
        ])
        ->assertRedirect(route('boats.show', $boat));

    expect($boat->refresh()->tech_sheet)->toBeNull();
});

test('every filter needs a name and the client must exist', function () {
    $this->actingAs($this->office)
        ->post(route('boats.store'), [
            'client_id' => 999,
            'name' => 'Sin cliente',
            'tech_sheet' => ['filters' => [['name' => '', 'reference' => 'X1']]],
        ])
        ->assertSessionHasErrors(['client_id', 'tech_sheet.filters.0.name']);

    expect(Boat::query()->count())->toBe(0);
});

test('the client page lists its boats and the new boat form comes prefilled', function () {
    $client = Client::factory()->create();
    Boat::factory()->for($client)->create(['name' => 'Cala Llonga']);

    $this->actingAs($this->office)
        ->get(route('clients.show', $client))
        ->assertInertia(fn (Assert $page) => $page
            ->has('client.data.boats', 1)
            ->where('client.data.boats.0.name', 'Cala Llonga'));

    $this->actingAs($this->office)
        ->get(route('boats.create', ['client' => $client->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->component('boats/Create')
            ->where('client.id', $client->id));
});

test('the client lookup finds clients by tax id and factusol code', function () {
    Client::factory()->create(['name' => 'Náutica Ciutadella SL', 'tax_id' => 'B07999888', 'factusol_code' => '430120', 'city' => 'Ciutadella']);
    Client::factory()->create(['name' => 'Otro cliente', 'tax_id' => 'B07111222', 'factusol_code' => '430999']);

    $this->actingAs($this->office)
        ->getJson(route('clients.lookup', ['q' => '999888']))
        ->assertOk()
        ->assertExactJson([
            ['value' => Client::query()->where('tax_id', 'B07999888')->value('id'), 'label' => 'Náutica Ciutadella SL', 'detail' => 'Ciutadella'],
        ]);

    $this->actingAs($this->office)
        ->getJson(route('clients.lookup', ['q' => '430120']))
        ->assertJsonCount(1)
        ->assertJsonPath('0.label', 'Náutica Ciutadella SL');
});

test('clients and ports with boats can not be deleted', function () {
    $port = Port::factory()->create();
    $boat = Boat::factory()->create(['port_id' => $port->id]);

    $this->actingAs($this->office)
        ->from(route('clients.show', $boat->client_id))
        ->delete(route('clients.destroy', $boat->client_id))
        ->assertRedirect(route('clients.show', $boat->client_id))
        ->assertInertiaFlash('toast.message', 'Este cliente tiene barcos. Bórralos o muévelos antes.');

    $this->actingAs($this->office)
        ->delete(route('ports.destroy', $port))
        ->assertInertiaFlash('toast.type', 'error');

    expect(Client::query()->count())->toBe(1)
        ->and(Port::query()->count())->toBe(1);
});

test('a boat can be deleted', function () {
    $boat = Boat::factory()->create();

    $this->actingAs($this->office)
        ->delete(route('boats.destroy', $boat))
        ->assertRedirect(route('boats.index'));

    expect(Boat::query()->count())->toBe(0);
});
