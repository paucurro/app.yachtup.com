<?php

use App\Models\User;
use App\Notifications\AccountAccessNotification;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create(['name' => 'Admin']);
});

function validUserData(array $overrides = []): array
{
    return [
        'name' => 'Biel Mas',
        'email' => 'biel@example.com',
        'role' => 'tecnico',
        'color' => '#16a34a',
        'locale' => 'es',
        'active' => true,
        ...$overrides,
    ];
}

test('only admins manage users', function (string $role) {
    $user = User::factory()->create(['role' => $role]);

    $this->actingAs($user)->get(route('users.index'))->assertForbidden();
    $this->actingAs($user)->post(route('users.store'), validUserData())->assertForbidden();
})->with(['oficina', 'tecnico']);

test('users can be filtered by search, role and status', function () {
    User::factory()->technician()->create(['name' => 'Toni Ferrer']);
    User::factory()->technician()->inactive()->create(['name' => 'Miquel Oliver']);
    User::factory()->office()->create(['name' => 'Laura Serra']);

    $this->actingAs($this->admin)
        ->get(route('users.index', ['role' => 'tecnico', 'status' => 'active']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('users/Index')
            ->has('users.data', 1)
            ->where('users.data.0.name', 'Toni Ferrer')
            ->has('roles', 3)
            ->has('locales', 3));

    $this->actingAs($this->admin)
        ->get(route('users.index', ['search' => 'laura']))
        ->assertInertia(fn (Assert $page) => $page->where('users.data.0.name', 'Laura Serra'));
});

test('a new user gets an email in their language to choose a password', function () {
    Notification::fake();

    $this->actingAs($this->admin)
        ->post(route('users.store'), validUserData(['email' => 'Lukas@Example.com', 'locale' => 'de']))
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('toast.message', 'Usuario creado. Le hemos enviado un enlace para que elija su contraseña.');

    $user = User::query()->where('email', 'lukas@example.com')->firstOrFail();

    expect($user->role->value)->toBe('tecnico')
        ->and(Hash::check('password', $user->password))->toBeFalse();

    Notification::assertSentTo($user, AccountAccessNotification::class, function ($notification, $channels, $notifiable, $locale) use ($user) {
        $mail = $notification->toMail($user);

        return $locale === 'de' && str_contains($mail->actionUrl, '/reset-password/');
    });
});

test('the access link lets the user set their password and log in', function () {
    Notification::fake();

    $this->actingAs($this->admin)->post(route('users.store'), validUserData());
    $user = User::query()->where('email', 'biel@example.com')->firstOrFail();

    $token = null;
    Notification::assertSentTo($user, AccountAccessNotification::class, function ($notification) use (&$token) {
        $token = $notification->token;

        return true;
    });

    $this->post(route('logout'));

    $this->post(route('password.update'), [
        'token' => $token,
        'email' => 'biel@example.com',
        'password' => 'una-clave-segura',
        'password_confirmation' => 'una-clave-segura',
    ])->assertSessionHasNoErrors();

    $this->post(route('login.store'), ['email' => 'biel@example.com', 'password' => 'una-clave-segura']);
    $this->assertAuthenticatedAs($user);
});

test('inactive new users get no email', function () {
    Notification::fake();

    $this->actingAs($this->admin)->post(route('users.store'), validUserData(['active' => false]));

    Notification::assertNothingSent();
});

test('emails must be unique and fields valid', function () {
    User::factory()->create(['email' => 'biel@example.com']);

    $this->actingAs($this->admin)
        ->post(route('users.store'), validUserData(['email' => 'BIEL@example.com', 'role' => 'capitan', 'color' => 'verde']))
        ->assertSessionHasErrors(['email', 'role', 'color']);
});

test('an admin can change role, colour and deactivate a user', function () {
    $user = User::factory()->technician()->create();

    $this->actingAs($this->admin)
        ->put(route('users.update', $user), validUserData(['email' => $user->email, 'role' => 'oficina', 'active' => false]))
        ->assertSessionHasNoErrors();

    $user->refresh();

    expect($user->role->value)->toBe('oficina')
        ->and($user->active)->toBeFalse();
});

test('admins can not demote or deactivate themselves', function () {
    $this->actingAs($this->admin)
        ->put(route('users.update', $this->admin), validUserData([
            'email' => $this->admin->email,
            'role' => 'tecnico',
            'active' => false,
        ]))
        ->assertSessionHasErrors([
            'role' => 'No puedes cambiar tu propio rol.',
            'active' => 'No puedes desactivar tu propia cuenta.',
        ]);

    expect($this->admin->refresh()->role->value)->toBe('admin');
});

test('the access email can be resent to active users only', function () {
    Notification::fake();
    $active = User::factory()->create();
    $inactive = User::factory()->inactive()->create();

    $this->actingAs($this->admin)->post(route('users.send-access', $active))->assertRedirect();
    $this->actingAs($this->admin)->post(route('users.send-access', $inactive))->assertForbidden();

    Notification::assertSentTo($active, AccountAccessNotification::class);
    Notification::assertNotSentTo($inactive, AccountAccessNotification::class);
});

test('users can not be deleted', function () {
    $user = User::factory()->create();

    $this->actingAs($this->admin)->delete('/usuarios/'.$user->id)->assertStatus(405);
});
