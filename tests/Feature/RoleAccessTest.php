<?php

use App\Models\User;

/*
| Which roles may open each section. Anything not listed for a role must be forbidden.
*/
dataset('sections', [
    'calendar' => ['calendar.index', ['admin', 'oficina', 'tecnico']],
    'my jobs' => ['my-jobs.index', ['tecnico']],
    'jobs' => ['work-orders.index', ['admin', 'oficina']],
    'clients' => ['clients.index', ['admin', 'oficina']],
    'boats' => ['boats.index', ['admin', 'oficina']],
    'absences' => ['absences.index', ['admin', 'oficina']],
    'billing' => ['billing.index', ['admin', 'oficina']],
    'hours report' => ['hours.index', ['admin', 'oficina']],
    'users' => ['users.index', ['admin']],
    'configuration' => ['configuration.index', ['admin']],
]);

test('each role can only open its own sections', function (string $route, array $allowedRoles) {
    foreach (['admin', 'oficina', 'tecnico'] as $role) {
        $user = User::factory()->create(['role' => $role]);

        $response = $this->actingAs($user)->get(route($route));

        in_array($role, $allowedRoles, true)
            ? $response->assertOk()
            : $response->assertForbidden();
    }
})->with('sections');

test('guests are sent to the login page from any section', function (string $route) {
    $this->get(route($route))->assertRedirect(route('login'));
})->with([
    'calendar.index', 'my-jobs.index', 'work-orders.index', 'clients.index', 'users.index',
]);
