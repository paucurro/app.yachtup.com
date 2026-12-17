<?php

namespace App\Http\Middleware;

use App\Enums\Language;
use App\Http\Resources\AuthUserResource;
use App\Services\NavigationBuilder;
use App\Services\TranslationCatalog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $locale = app()->getLocale();
        $user = $request->user();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user ? AuthUserResource::make($user)->resolve($request) : null,
            ],
            'navigation' => fn () => $user ? app(NavigationBuilder::class)->for($user) : [],
            'locale' => $locale,
            'locales' => Language::options(),
            // Sent once per language: the client keeps it until the language changes.
            'translations' => Inertia::once(fn () => app(TranslationCatalog::class)->forLocale($locale))
                ->as("translations.{$locale}"),
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
