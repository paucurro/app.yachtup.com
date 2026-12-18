<?php

use App\Enums\WorkOrderStatus;
use App\Models\Boat;
use App\Models\Client;
use App\Models\User;
use App\Models\WorkOrder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->office = User::factory()->office()->create();
});

test('lists load 100 rows at a time', function () {
    Client::factory()->count(101)->create();

    $this->actingAs($this->office)
        ->get(route('clients.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('clients.data', 100)
            ->where('clients.meta.total', 101));

    $this->actingAs($this->office)
        ->get(route('clients.index', ['page' => 2]))
        ->assertInertia(fn (Assert $page) => $page->has('clients.data', 1));
});

test('a list is sorted by the chosen column in both directions', function () {
    Client::factory()->create(['name' => 'Bernat']);
    Client::factory()->create(['name' => 'Aina']);
    Client::factory()->create(['name' => 'Catalina']);

    $this->actingAs($this->office)
        ->get(route('clients.index', ['sort' => '-name']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.sort', '-name')
            ->where('clients.data.0.name', 'Catalina')
            ->where('clients.data.2.name', 'Aina'));

    $this->actingAs($this->office)
        ->get(route('clients.index', ['sort' => 'name']))
        ->assertInertia(fn (Assert $page) => $page->where('clients.data.0.name', 'Aina'));
});

test('an unknown sort column falls back to the default order', function () {
    Client::factory()->create(['name' => 'Bernat']);
    Client::factory()->create(['name' => 'Aina']);

    $this->actingAs($this->office)
        ->get(route('clients.index', ['sort' => '-email);drop table clients']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.sort', 'name')
            ->where('clients.data.0.name', 'Aina'));
});

test('boats can be sorted by their client name', function () {
    Boat::factory()->for(Client::factory()->create(['name' => 'Zoe Marine']))->create(['name' => 'Alfa']);
    Boat::factory()->for(Client::factory()->create(['name' => 'Aina Pons']))->create(['name' => 'Zulu']);

    $this->actingAs($this->office)
        ->get(route('boats.index', ['sort' => 'client']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('boats.data.0.name', 'Zulu')
            ->where('boats.data.1.name', 'Alfa'));
});

test('jobs sort by status in the order of their life, not alphabetically', function () {
    WorkOrder::factory()->status(WorkOrderStatus::Paid)->create();
    WorkOrder::factory()->status(WorkOrderStatus::Pending)->create();
    WorkOrder::factory()->status(WorkOrderStatus::Finished)->create();

    $this->actingAs($this->office)
        ->get(route('work-orders.index', ['sort' => 'status']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('workOrders.data.0.status.value', 'pendiente')
            ->where('workOrders.data.1.status.value', 'terminado')
            ->where('workOrders.data.2.status.value', 'cobrado'));

    $this->actingAs($this->office)
        ->get(route('work-orders.index', ['sort' => '-status']))
        ->assertInertia(fn (Assert $page) => $page->where('workOrders.data.0.status.value', 'cobrado'));
});
