<?php

use App\Http\Controllers\Admin\ClearCachesController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\Catalog\AbsenceTypeController;
use App\Http\Controllers\Catalog\DisplayScreenController;
use App\Http\Controllers\Catalog\HolidayController;
use App\Http\Controllers\Catalog\PortController;
use App\Http\Controllers\Catalog\VehicleController;
use App\Http\Controllers\Catalog\WorkOrderTypeController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DisplayController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\Office\AbsenceController;
use App\Http\Controllers\Office\BillingController;
use App\Http\Controllers\Office\BoatController;
use App\Http\Controllers\Office\BoatLookupController;
use App\Http\Controllers\Office\ClientController;
use App\Http\Controllers\Office\ClientImportController;
use App\Http\Controllers\Office\ClientLookupController;
use App\Http\Controllers\Office\HoursReportController;
use App\Http\Controllers\Office\PlanningCheckController;
use App\Http\Controllers\Office\WorkOrderAssignmentController;
use App\Http\Controllers\Office\WorkOrderAttachmentController;
use App\Http\Controllers\Office\WorkOrderController;
use App\Http\Controllers\Office\WorkOrderLookupController;
use App\Http\Controllers\Office\WorkOrderStatusController;
use App\Http\Controllers\PwaController;
use App\Http\Controllers\ReportAttachmentController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReportStatusController;
use App\Http\Controllers\ReportTimeEntryController;
use App\Http\Controllers\Technician\MyJobController;
use App\Http\Controllers\Technician\OpenReportController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/inicio')->name('home');

Route::put('idioma', [LocaleController::class, 'update'])
    ->middleware('throttle:20,1')
    ->name('locale.update');

// Offline mode: service worker and manifest from the site root.
Route::get('{file}', PwaController::class)
    ->whereIn('file', ['sw.js', 'manifest.webmanifest'])
    ->name('pwa');

// Workshop screen: no login, a secret and revocable link.
Route::get('pantalla/{token}', DisplayController::class)
    ->middleware('throttle:120,1')
    ->name('display.show');

Route::middleware('auth')->group(function () {
    Route::get('inicio', DashboardController::class)->name('dashboard');

    Route::get('calendario', CalendarController::class)->name('calendar.index');
    Route::get('partes/{report}', [ReportController::class, 'show'])->name('reports.show');
    Route::put('partes/{report}', [ReportController::class, 'update'])->name('reports.update');
    Route::post('partes/{report}/enviar', [ReportStatusController::class, 'submit'])->name('reports.submit');
    Route::post('partes/{report}/firmar', [ReportStatusController::class, 'sign'])->name('reports.sign');
    Route::post('partes/{report}/reabrir', [ReportStatusController::class, 'reopen'])->name('reports.reopen');
    Route::get('partes/{report}/pdf', [ReportStatusController::class, 'pdf'])->name('reports.pdf');
    Route::post('partes/{report}/fotos', [ReportAttachmentController::class, 'store'])->name('reports.attachments.store');
    Route::post('partes/{report}/tramos/iniciar', [ReportTimeEntryController::class, 'start'])->name('reports.time-entries.start');
    Route::post('partes/{report}/tramos/parar', [ReportTimeEntryController::class, 'stop'])->name('reports.time-entries.stop');
    Route::post('partes/{report}/tramos', [ReportTimeEntryController::class, 'store'])->name('reports.time-entries.store');
    Route::put('tramos/{timeEntry}', [ReportTimeEntryController::class, 'update'])->name('time-entries.update');
    Route::delete('tramos/{timeEntry}', [ReportTimeEntryController::class, 'destroy'])->name('time-entries.destroy');
    Route::get('adjuntos/{attachment}', [AttachmentController::class, 'show'])->name('attachments.show');
    Route::delete('adjuntos/{attachment}', [AttachmentController::class, 'destroy'])->name('attachments.destroy');

    Route::middleware('can:access-technician-area')->group(function () {
        Route::get('mis-trabajos', [MyJobController::class, 'index'])->name('my-jobs.index');
        Route::get('mis-trabajos/{assignment}', [MyJobController::class, 'show'])->name('my-jobs.show');
        Route::post('mis-trabajos/{assignment}/parte', OpenReportController::class)->name('my-jobs.report');
    });

    Route::middleware(['can:access-office', 'precognitive'])->group(function () {
        Route::resource('puertos', PortController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['puertos' => 'port'])
            ->names('ports');

        Route::get('trabajos/buscar', WorkOrderLookupController::class)->name('work-orders.lookup');
        Route::resource('trabajos', WorkOrderController::class)
            ->parameters(['trabajos' => 'workOrder'])
            ->names('work-orders');
        Route::post('trabajos/{workOrder}/estado', WorkOrderStatusController::class)->name('work-orders.status');
        Route::post('trabajos/{workOrder}/adjuntos', [WorkOrderAttachmentController::class, 'store'])->name('work-orders.attachments.store');
        Route::post('trabajos/{workOrder}/asignaciones', [WorkOrderAssignmentController::class, 'store'])->name('work-orders.assignments.store');
        Route::put('asignaciones/{assignment}', [WorkOrderAssignmentController::class, 'update'])->name('assignments.update');
        Route::delete('asignaciones/{assignment}', [WorkOrderAssignmentController::class, 'destroy'])->name('assignments.destroy');
        Route::get('planificacion/comprobar', PlanningCheckController::class)->name('planning.check');
        Route::get('clientes/buscar', ClientLookupController::class)->name('clients.lookup');
        Route::get('clientes/importar', [ClientImportController::class, 'create'])->name('clients.import.create');
        Route::post('clientes/importar', [ClientImportController::class, 'store'])->name('clients.import.store');
        Route::get('clientes/importar/{import}', [ClientImportController::class, 'show'])->name('clients.import.show');
        Route::post('clientes/importar/{import}', [ClientImportController::class, 'run'])->name('clients.import.run');
        Route::resource('clientes', ClientController::class)
            ->parameters(['clientes' => 'client'])
            ->names('clients');
        Route::get('barcos/buscar', BoatLookupController::class)->name('boats.lookup');
        Route::resource('barcos', BoatController::class)
            ->parameters(['barcos' => 'boat'])
            ->names('boats');
        Route::resource('ausencias', AbsenceController::class)
            ->only(['index', 'store', 'show', 'update', 'destroy'])
            ->parameters(['ausencias' => 'absence'])
            ->names('absences');
        Route::get('facturacion', BillingController::class)->name('billing.index');
        Route::get('informes/horas', [HoursReportController::class, 'index'])->name('hours.index');
        Route::get('informes/horas/excel', [HoursReportController::class, 'export'])->name('hours.export');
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
        // Same commands as cart.bat, for servers without a console.
        Route::get('cart', ClearCachesController::class)->middleware('throttle:6,1')->name('cart');

        Route::prefix('configuracion')->group(function () {
            Route::resource('vehiculos', VehicleController::class)
                ->only(['index', 'store', 'update', 'destroy'])
                ->parameters(['vehiculos' => 'vehicle'])
                ->names('vehicles');

            Route::resource('tipos-ausencia', AbsenceTypeController::class)
                ->only(['index', 'store', 'update', 'destroy'])
                ->parameters(['tipos-ausencia' => 'absenceType'])
                ->names('absence-types');

            Route::resource('pantallas', DisplayScreenController::class)
                ->only(['index', 'store', 'update', 'destroy'])
                ->parameters(['pantallas' => 'displayScreen'])
                ->names('display-screens');
            Route::post('pantallas/{displayScreen}/enlace', [DisplayScreenController::class, 'regenerateToken'])
                ->name('display-screens.regenerate');

            Route::resource('festivos', HolidayController::class)
                ->only(['index', 'store', 'update', 'destroy'])
                ->parameters(['festivos' => 'holiday'])
                ->names('holidays');

            Route::resource('tipos-trabajo', WorkOrderTypeController::class)
                ->except(['show'])
                ->parameters(['tipos-trabajo' => 'workOrderType'])
                ->names('work-order-types');
        });
    });
});

require __DIR__.'/settings.php';
