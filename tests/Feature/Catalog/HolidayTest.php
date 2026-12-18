<?php

use App\Models\Holiday;
use App\Models\User;
use Database\Seeders\HolidaySeeder;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

test('only admins manage holidays', function (string $role, int $status) {
    $this->actingAs(User::factory()->create(['role' => $role]))
        ->get(route('holidays.index'))
        ->assertStatus($status);
})->with([
    'admin' => ['admin', 200],
    'office' => ['oficina', 403],
    'technician' => ['tecnico', 403],
]);

test('the seeder loads the twelve general holidays of 2027 and the local ones of Palma', function () {
    $this->seed(HolidaySeeder::class);
    $this->seed(HolidaySeeder::class);

    expect(Holiday::query()->whereNull('locality')->count())->toBe(12)
        ->and(Holiday::query()->where('locality', 'Palma')->pluck('date')->map->toDateString()->all())
        ->toEqualCanonicalizing(['2027-01-20', '2027-06-24'])
        ->and(Holiday::query()->whereDate('date', '2027-03-01')->value('name'))->toBe('Día de las Illes Balears');
});

test('holidays are listed by year', function () {
    Carbon::setTestNow('2027-02-01');
    Holiday::factory()->create(['date' => '2027-05-01', 'name' => 'Fiesta del Trabajo']);
    Holiday::factory()->create(['date' => '2028-01-01', 'name' => 'Año Nuevo']);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('holidays.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('configuration/Holidays')
            ->where('filters.year', '2027')
            ->has('holidays.data', 1)
            ->where('holidays.data.0.name', 'Fiesta del Trabajo')
            ->where('years', [['value' => '2027', 'label' => '2027'], ['value' => '2028', 'label' => '2028']]));
});

test('a local holiday needs its municipality and a day can not be repeated in the same place', function () {
    $admin = User::factory()->admin()->create();
    Holiday::factory()->create(['date' => '2027-01-01']);

    $this->actingAs($admin)
        ->post(route('holidays.store'), ['date' => '2027-01-20', 'name' => 'Sant Sebastià', 'scope' => 'local', 'locality' => ''])
        ->assertSessionHasErrors(['locality' => 'Indica el municipio del festivo local.']);

    $this->actingAs($admin)
        ->post(route('holidays.store'), ['date' => '2027-01-01', 'name' => 'Repetido', 'scope' => 'nacional'])
        ->assertSessionHasErrors(['date' => 'Ya hay un festivo ese día.']);

    $this->actingAs($admin)
        ->post(route('holidays.store'), ['date' => '2027-01-01', 'name' => 'Otro', 'scope' => 'local', 'locality' => 'Maó'])
        ->assertSessionHasNoErrors();

    $this->actingAs($admin)
        ->post(route('holidays.store'), ['date' => '2027-01-17', 'name' => 'Sant Antoni', 'scope' => 'nacional', 'locality' => 'Sa Pobla'])
        ->assertSessionHasNoErrors();

    expect(Holiday::query()->where('name', 'Sant Antoni')->value('locality'))->toBeNull();
});

test('a holiday can be updated and deleted', function () {
    $admin = User::factory()->admin()->create();
    $holiday = Holiday::factory()->create(['date' => '2027-12-26']);

    $this->actingAs($admin)
        ->put(route('holidays.update', $holiday), ['date' => '2027-12-27', 'name' => 'Sant Esteve', 'scope' => 'autonomico'])
        ->assertSessionHasNoErrors();

    expect($holiday->refresh()->date->toDateString())->toBe('2027-12-27');

    $this->actingAs($admin)->delete(route('holidays.destroy', $holiday))->assertRedirect();

    expect(Holiday::query()->count())->toBe(0);
});
