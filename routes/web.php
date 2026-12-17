<?php

use App\Http\Controllers\Catalog\PortController;
use App\Http\Controllers\LocaleController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/inicio')->name('home');

Route::put('idioma', [LocaleController::class, 'update'])
    ->middleware('throttle:20,1')
    ->name('locale.update');

Route::middleware('auth')->group(function () {
    Route::inertia('inicio', 'Dashboard')->name('dashboard');

    Route::inertia('calendario', 'ComingSoon', ['section' => 'Calendar', 'phase' => 2])->name('calendar.index');

    Route::middleware('can:access-technician-area')->group(function () {
        Route::inertia('mis-trabajos', 'ComingSoon', ['section' => 'My jobs', 'phase' => 2])->name('my-jobs.index');
    });

    Route::middleware(['can:access-office', 'precognitive'])->group(function () {
        Route::resource('puertos', PortController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['puertos' => 'port'])
            ->names('ports');

        Route::inertia('trabajos', 'ComingSoon', ['section' => 'Jobs', 'phase' => 1])->name('jobs.index');
        Route::inertia('clientes', 'ComingSoon', ['section' => 'Clients', 'phase' => 1])->name('clients.index');
        Route::inertia('barcos', 'ComingSoon', ['section' => 'Boats', 'phase' => 1])->name('boats.index');
        Route::inertia('ausencias', 'ComingSoon', ['section' => 'Absences', 'phase' => 2])->name('absences.index');
        Route::inertia('facturacion', 'ComingSoon', ['section' => 'Billing', 'phase' => 4])->name('billing.index');
    });

    Route::middleware('can:access-admin')->group(function () {
        Route::inertia('usuarios', 'ComingSoon', ['section' => 'Users', 'phase' => 1])->name('users.index');
        Route::inertia('configuracion', 'ComingSoon', ['section' => 'Configuration', 'phase' => 4])->name('configuration.index');
    });
});

require __DIR__.'/settings.php';
