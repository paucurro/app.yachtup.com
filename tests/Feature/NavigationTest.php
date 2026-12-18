<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function navigationKeys(User $user): array
{
    $keys = [];

    test()->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(function (Assert $page) use (&$keys) {
            $keys = collect($page->toArray()['props']['navigation'])
                ->flatMap(fn (array $group) => array_column($group['items'], 'key'))
                ->all();
        });

    return $keys;
}

test('technicians see only their own work areas', function () {
    expect(navigationKeys(User::factory()->technician()->create()))
        ->toBe(['dashboard', 'my-jobs', 'calendar']);
});

test('office staff see office areas but not administration', function () {
    expect(navigationKeys(User::factory()->office()->create()))
        ->toBe(['dashboard', 'jobs', 'calendar', 'clients', 'boats', 'ports', 'absences', 'billing', 'hours']);
});

test('admins see everything except the technician area', function () {
    expect(navigationKeys(User::factory()->admin()->create()))
        ->toBe(['dashboard', 'jobs', 'calendar', 'clients', 'boats', 'ports', 'absences', 'billing', 'hours', 'users', 'configuration']);
});

test('menu titles follow the user language', function () {
    $user = User::factory()->office()->create(['locale' => 'de']);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('navigation.0.items.1.title', 'Aufträge')
            ->where('navigation.0.items.1.href', '/trabajos'));
});
