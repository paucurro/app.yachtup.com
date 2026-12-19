<?php

namespace App\Providers;

use App\Models\User;
use App\Services\UiFirstTranslationLoader;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Translation\FileLoader;
use Illuminate\Validation\Rules\Password;
use Inertia\ExceptionResponse;
use Inertia\Inertia;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->extend('translation.loader', function (FileLoader $loader): UiFirstTranslationLoader {
            $uiFirst = new UiFirstTranslationLoader($this->app->make(Filesystem::class), $loader->paths());

            foreach ($loader->jsonPaths() as $path) {
                $uiFirst->addJsonPath($path);
            }

            foreach ($loader->namespaces() as $namespace => $hint) {
                $uiFirst->addNamespace($namespace, $hint);
            }

            return $uiFirst;
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureTranslations();
        $this->configureGates();
        $this->configureErrorPages();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        // Catch N+1 queries while developing.
        Model::preventLazyLoading(! app()->isProduction());

        // Spanish URLs: /clientes/crear, /clientes/{client}/editar.
        Route::resourceVerbs(['create' => 'crear', 'edit' => 'editar']);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }

    /**
     * App UI strings live in lang/ui/{locale}.json, apart from the laravel-lang files, and win over them.
     */
    protected function configureTranslations(): void
    {
        Lang::addJsonPath(lang_path('ui'));
    }

    /**
     * Role-based access to app areas. Model-level permissions go in Policies.
     */
    protected function configureGates(): void
    {
        Gate::define('access-office', fn (User $user): bool => $user->role->canAccessOffice());
        Gate::define('access-admin', fn (User $user): bool => $user->role->isAdmin());
        Gate::define('access-technician-area', fn (User $user): bool => $user->role->isTechnician());
    }

    /**
     * Friendly, translated error pages instead of the default HTML ones.
     * Server errors keep the detailed debug page while developing.
     */
    protected function configureErrorPages(): void
    {
        Inertia::handleExceptionsUsing(function (ExceptionResponse $response) {
            $status = $response->statusCode();

            if ($status >= 500 && config('app.debug')) {
                return null;
            }

            if (in_array($status, [403, 404, 429, 500, 503], true)) {
                return $response->render('ErrorPage', ['status' => $status])->withSharedData();
            }

            return null;
        });
    }
}
