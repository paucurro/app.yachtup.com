<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('the root url sends users to the dashboard', function () {
    $this->get('/')->assertRedirect('/inicio');
});

test('guests are redirected to the login page', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('auth.user.id', $user->id)
            ->where('auth.user.role', 'tecnico')
            ->where('auth.user.role_label', 'Técnico')
            ->missing('auth.user.password'));
});
