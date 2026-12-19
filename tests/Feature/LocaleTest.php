<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;
use Inertia\Support\Header;
use Inertia\Testing\AssertableInertia as Assert;

test('spanish is the default interface language', function () {
    $this->withHeader('Accept-Language', 'fr-FR,fr;q=0.9')
        ->get(route('login'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('locale', 'es')
            ->where('translations.Log in', 'Iniciar sesión')
            ->has('locales', 3));
});

test('guests get their browser language when it is supported', function () {
    $this->withHeader('Accept-Language', 'de-DE,de;q=0.9,en;q=0.8')
        ->get(route('login'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('locale', 'de')
            ->where('translations.Log in', 'Anmelden'));
});

test('guests can switch language for their session', function () {
    $this->from(route('login'))
        ->put(route('locale.update'), ['locale' => 'en'])
        ->assertRedirect(route('login'));

    $this->get(route('login'))
        ->assertInertia(fn (Assert $page) => $page->where('locale', 'en'));
});

test('a user language is saved and follows them to every device', function () {
    $user = User::factory()->create(['locale' => 'es']);

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->put(route('locale.update'), ['locale' => 'de'])
        ->assertRedirect(route('dashboard'));

    expect($user->refresh()->locale->value)->toBe('de');

    // A fresh session (another device) still uses the saved language.
    $this->flushSession();
    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('locale', 'de')
            ->where('translations.My jobs', 'Meine Aufträge'));
});

test('unsupported languages are rejected with a translated message', function () {
    $this->from(route('login'))
        ->put(route('locale.update'), ['locale' => 'fr'])
        ->assertSessionHasErrors(['locale' => 'El valor seleccionado para idioma no es válido.']);
});

test('validation messages use the interface language', function () {
    $user = User::factory()->create(['locale' => 'de']);

    $this->actingAs($user)
        ->from(route('profile.edit'))
        ->patch(route('profile.update'), ['name' => '', 'email' => $user->email])
        ->assertSessionHasErrors(['name' => 'Name muss ausgefüllt werden.']);
});

test('translations are sent once per language and resent when it changes', function () {
    $user = User::factory()->create(['locale' => 'es']);

    $inertiaVisit = fn (array $alreadyLoaded) => $this->actingAs($user)->withHeaders([
        Header::INERTIA => 'true',
        Header::VERSION => (string) app(HandleInertiaRequests::class)->version(request()),
        Header::EXCEPT_ONCE_PROPS => implode(',', $alreadyLoaded),
    ])->get(route('dashboard'));

    // Client already holds the Spanish strings: they are not sent again.
    expect($inertiaVisit(['translations.es'])->json('props'))->not->toHaveKey('translations');

    // After switching to German the key no longer matches, so German strings arrive.
    $user->update(['locale' => 'de']);
    expect($inertiaVisit(['translations.es'])->json('props.translations.Log out'))->toBe('Abmelden');
});

test('the password reset email is sent in the user language', function () {
    Notification::fake();
    $user = User::factory()->create(['locale' => 'de']);

    $this->post(route('password.email'), ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, fn ($notification, $channels, $notifiable, $locale) => $locale === 'de');
});

test('every app interface string has spanish and german translations', function () {
    $spanish = json_decode(file_get_contents(lang_path('ui/es.json')), true);
    $german = json_decode(file_get_contents(lang_path('ui/de.json')), true);

    expect(array_keys($german))->toEqualCanonicalizing(array_keys($spanish));
});

test('the app strings win over the laravel-lang ones with the same key', function () {
    expect(__('Start', [], 'es'))->toBe('Inicio')
        ->and(__('Stop', [], 'es'))->toBe('Parar')
        ->and(__('Open', [], 'de'))->toBe('Öffnen')
        // Framework-only strings still come from laravel-lang.
        ->and(__('Log in', [], 'es'))->toBe('Iniciar sesión');

    $this->get(route('login'))
        ->assertInertia(fn (Assert $page) => $page->where('translations.Start', 'Inicio'));
});
