<?php

namespace App\Http\Controllers;

use App\Actions\Reports\SaveReportContent;
use App\Enums\TimeEntryType;
use App\Http\Requests\Reports\SaveReportRequest;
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

        $report->load([...ReportResource::relations(), 'workOrder.materials']);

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

    /**
     * Autosave of the answers, free text and materials (JSON).
     */
    public function update(SaveReportRequest $request, Report $report, SaveReportContent $saveContent): ReportResource
    {
        /** @var array<string, mixed> $answers */
        $answers = $request->validated('answers') ?? [];

        $saveContent->handle($report, $answers, $request->validated('free_text'), $request->materials());

        return ReportResource::forPage($report);
    }
}
