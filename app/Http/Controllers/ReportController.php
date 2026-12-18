<?php

namespace App\Http\Controllers;

use App\Enums\TimeEntryType;
use App\Http\Resources\ReportResource;
use App\Models\Report;
use App\Models\Vehicle;
use App\Models\WorkOrderMaterial;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The report page: the technician fills it in on the boat, the office reviews it.
 */
class ReportController extends Controller
{
    public function show(Report $report): Response
    {
        Gate::authorize('view', $report);

        $report->load([...ReportResource::relations(), 'logs.user:id,name', 'workOrder.materials']);

        return Inertia::render('reports/Show', [
            'report' => ReportResource::make($report),
            'plannedMaterials' => $report->workOrder->materials
                ->map(fn (WorkOrderMaterial $material) => [
                    'id' => $material->id,
                    'quantity' => (float) $material->quantity,
                    'description' => $material->description,
                ])->values()->all(),
            'entryTypes' => TimeEntryType::options(),
            'vehicles' => fn () => array_values(Vehicle::query()->orderBy('name')->get(['id', 'name', 'plate'])
                ->map(fn (Vehicle $vehicle) => ['value' => $vehicle->id, 'label' => "{$vehicle->name} · {$vehicle->plate}"])
                ->all()),
        ]);
    }
}
