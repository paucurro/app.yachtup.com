<?php

use App\Models\Absence;
use App\Models\DisplayScreen;
use App\Models\User;
use App\Models\WorkOrderAssignment;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

test('only admins manage screens', function (string $role, int $status) {
    $this->actingAs(User::factory()->create(['role' => $role]))
        ->get(route('display-screens.index'))
        ->assertStatus($status);
})->with([
    'admin' => ['admin', 200],
    'office' => ['oficina', 403],
]);

test('an admin creates a screen with its own secret link', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->post(route('display-screens.store'), ['name' => 'Taller Palma', 'default_view' => 'day', 'idle_seconds' => 90, 'active' => true])
        ->assertSessionHasNoErrors();

    $screen = DisplayScreen::query()->sole();

    expect(strlen($screen->token))->toBe(48)
        ->and($screen->default_view->value)->toBe('day');
});

test('the screen shows the calendar without login, in its default view', function () {
    Carbon::setTestNow('2027-05-05 09:00');
    $screen = DisplayScreen::factory()->create(['default_view' => 'day']);
    $technician = User::factory()->technician()->create();
    WorkOrderAssignment::factory()->for($technician)->on('2027-05-05')->create();
    Absence::factory()->for($technician)->on('2027-05-05')->create();

    $this->get(route('display.show', $screen->token))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('display/Show')
            ->where('screen.idle_seconds', 120)
            ->where('board.period.view', 'day')
            ->where('board.rows.0.cells.2027-05-05.absences.0.label', 'Ausente')
            ->has('board.rows.0.cells.2027-05-05.assignments.0.boat')
            ->missing('screen.token'));

    expect($screen->refresh()->last_seen_at)->not->toBeNull();
});

test('an inactive screen or an old link shows nothing', function () {
    $inactive = DisplayScreen::factory()->inactive()->create();
    $screen = DisplayScreen::factory()->create();
    $oldToken = $screen->token;

    $this->get(route('display.show', $inactive->token))->assertNotFound();

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('display-screens.regenerate', $screen))
        ->assertInertiaFlash('toast.message', 'Enlace nuevo creado. El anterior ya no funciona.');

    auth()->logout();

    $this->get(route('display.show', $oldToken))->assertNotFound();
    $this->get(route('display.show', $screen->refresh()->token))->assertOk();
});

test('a screen can be updated and deleted', function () {
    $admin = User::factory()->admin()->create();
    $screen = DisplayScreen::factory()->create();

    $this->actingAs($admin)
        ->put(route('display-screens.update', $screen), ['name' => 'Recepción', 'default_view' => 'month', 'idle_seconds' => 5, 'active' => false])
        ->assertSessionHasErrors('idle_seconds');

    $this->actingAs($admin)
        ->put(route('display-screens.update', $screen), ['name' => 'Recepción', 'default_view' => 'month', 'idle_seconds' => 300, 'active' => false])
        ->assertSessionHasNoErrors();

    expect($screen->refresh()->active)->toBeFalse();

    $this->actingAs($admin)->delete(route('display-screens.destroy', $screen))->assertRedirect();

    expect(DisplayScreen::query()->count())->toBe(0);
});
