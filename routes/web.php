<?php

use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Catalog\AbsenceTypeController;
use App\Http\Controllers\Catalog\PortController;
use App\Http\Controllers\Catalog\VehicleController;
use App\Http\Controllers\Catalog\WorkOrderTypeController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\Office\BoatController;
use App\Http\Controllers\Office\ClientController;
use App\Http\Controllers\Office\ClientLookupController;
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
        Route::get('clientes/buscar', ClientLookupController::class)->name('clients.lookup');
        Route::resource('clientes', ClientController::class)
            ->parameters(['clientes' => 'client'])
            ->names('clients');
        Route::resource('barcos', BoatController::class)
            ->parameters(['barcos' => 'boat'])
            ->names('boats');
        Route::inertia('ausencias', 'ComingSoon', ['section' => 'Absences', 'phase' => 2])->name('absences.index');
        Route::inertia('facturacion', 'ComingSoon', ['section' => 'Billing', 'phase' => 4])->name('billing.index');
    });

    Route::middleware(['can:access-admin', 'precognitive'])->group(function () {
        Route::resource('usuarios', UserController::class)
            ->only(['index', 'store', 'update'])
            ->parameters(['usuarios' => 'user'])
            ->names('users');
        Route::post('usuarios/{user}/acceso', [UserController::class, 'sendAccess'])
            ->middleware('throttle:6,1')
            ->name('users.send-access');
        Route::inertia('configuracion', 'configuration/Index')->name('configuration.index');

        Route::prefix('configuracion')->group(function () {
            Route::resource('vehiculos', VehicleController::class)
                ->only(['index', 'store', 'update', 'destroy'])
                ->parameters(['vehiculos' => 'vehicle'])
                ->names('vehicles');

            Route::resource('tipos-ausencia', AbsenceTypeController::class)
                ->only(['index', 'store', 'update', 'destroy'])
                ->parameters(['tipos-ausencia' => 'absenceType'])
                ->names('absence-types');

            Route::resource('tipos-trabajo', WorkOrderTypeController::class)
                ->except(['show'])
                ->parameters(['tipos-trabajo' => 'workOrderType'])
                ->names('work-order-types');
        });
    });
});

require __DIR__.'/settings.php';
