<?php

use App\Actions\Maintenance\ClearCaches;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;

test('the admin clears the caches like cart.bat', function () {
    foreach (ClearCaches::COMMANDS as $command) {
        Artisan::shouldReceive('call')->with($command)->once()->andReturn(0);
    }

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('cart'))
        ->assertOk()
        ->assertJsonPath('laravel', app()->version())
        ->assertJsonPath('commands', array_fill_keys(ClearCaches::COMMANDS, 'ok'));
});

test('nobody else can clear the caches', function (string $role) {
    Artisan::shouldReceive('call')->never();

    $this->actingAs(User::factory()->create(['role' => $role]))
        ->get(route('cart'))
        ->assertForbidden();
})->with(['oficina', 'tecnico']);

test('guests are sent to the login', function () {
    $this->get(route('cart'))->assertRedirect(route('login'));
});
