<?php

use App\Models\Client;
use App\Models\ClientContact;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->office = User::factory()->office()->create();
});

test('technicians can not see clients', function () {
    $client = Client::factory()->create();
    $technician = User::factory()->technician()->create();

    $this->actingAs($technician)->get(route('clients.index'))->assertForbidden();
    $this->actingAs($technician)->get(route('clients.show', $client))->assertForbidden();
});

test('clients can be searched by name, tax id or city', function () {
    Client::factory()->create(['name' => 'Náutica Sóller SL', 'tax_id' => 'B07123456', 'city' => 'Sóller']);
    Client::factory()->create(['name' => 'Hans Müller', 'tax_id' => 'DE811111111', 'city' => 'Andratx']);

    $this->actingAs($this->office)
        ->get(route('clients.index', ['search' => 'DE811']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('clients/Index')
            ->has('clients.data', 1)
            ->where('clients.data.0.name', 'Hans Müller')
            ->where('clients.data.0.contacts_count', 0));
});

test('a client is created with contacts and opens its page', function () {
    $response = $this->actingAs($this->office)->post(route('clients.store'), [
        'name' => 'Velas Mallorca SL',
        'tax_id' => 'b-07.654 321',
        'email' => 'info@velas.test',
        'city' => 'Palma',
        'contacts' => [
            ['name' => 'Joan Riera', 'position' => 'Capitán', 'phone' => '600 111 222'],
            ['name' => 'Ana Pons', 'email' => 'ana@velas.test'],
        ],
    ]);

    $client = Client::query()->with('contacts')->firstOrFail();

    $response->assertRedirect(route('clients.show', $client));

    expect($client->tax_id)->toBe('B07654321')
        ->and($client->contacts->pluck('name')->all())->toBe(['Ana Pons', 'Joan Riera']);

    $this->actingAs($this->office)
        ->get(route('clients.show', $client))
        ->assertInertia(fn (Assert $page) => $page
            ->component('clients/Show')
            ->where('client.data.name', 'Velas Mallorca SL')
            ->has('client.data.contacts', 2));
});

test('contacts need a name and a valid email', function () {
    $this->actingAs($this->office)
        ->post(route('clients.store'), [
            'name' => 'X',
            'contacts' => [['name' => '', 'email' => 'no-es-email']],
        ])
        ->assertSessionHasErrors([
            'contacts.0.name' => 'El campo nombre es obligatorio.',
            'contacts.0.email' => 'El campo correo electrónico no es un correo válido.',
        ]);
});

test('updating a client syncs its contacts', function () {
    $client = Client::factory()->create();
    $kept = ClientContact::factory()->for($client)->create(['name' => 'Kept']);
    ClientContact::factory()->for($client)->create(['name' => 'Removed']);
    $otherClientsContact = ClientContact::factory()->create(['name' => 'Not mine']);

    $this->actingAs($this->office)
        ->put(route('clients.update', $client), [
            'name' => $client->name,
            'contacts' => [
                ['id' => $kept->id, 'name' => 'Kept renamed'],
                ['id' => $otherClientsContact->id, 'name' => 'Should be new'],
                ['name' => 'Brand new'],
            ],
        ])
        ->assertRedirect(route('clients.show', $client));

    expect($client->contacts()->pluck('name')->sort()->values()->all())
        ->toBe(['Brand new', 'Kept renamed', 'Should be new'])
        ->and($otherClientsContact->refresh()->name)->toBe('Not mine');
});

test('factusol codes are unique', function () {
    Client::factory()->create(['factusol_code' => '000123']);

    $this->actingAs($this->office)
        ->post(route('clients.store'), ['name' => 'Otro', 'factusol_code' => '000123'])
        ->assertSessionHasErrors(['factusol_code' => 'El campo código Factusol ya ha sido registrado.']);
});

test('a client can be deleted with its contacts', function () {
    $client = Client::factory()->has(ClientContact::factory()->count(2), 'contacts')->create();

    $this->actingAs($this->office)
        ->delete(route('clients.destroy', $client))
        ->assertRedirect(route('clients.index'));

    expect(Client::query()->count())->toBe(0)
        ->and(ClientContact::query()->count())->toBe(0);
});
