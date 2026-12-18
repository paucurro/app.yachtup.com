<?php

namespace App\Http\Resources;

use App\Models\Report;
use App\Models\ReportLog;
use App\Models\ReportMaterial;
use App\Models\ReportTimeEntry;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Everything the report page needs. Also the answer of the report's JSON endpoints,
 * so the page can keep working from its own copy (and, later, offline).
 *
 * @mixin Report
 */
class ReportResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $workOrder = $this->workOrder;
        $boat = $workOrder->boat;
        $user = $request->user();

        return [
            'id' => $this->id,
            'date' => $this->date->toDateString(),
            'status' => [
                'value' => $this->status->value,
                'label' => $this->status->label(),
                'tone' => $this->status->tone(),
            ],
            'answers' => (object) ($this->answers ?? []),
            'free_text' => $this->free_text,
            'submitted_at' => $this->submitted_at?->toIso8601String(),
            'signed_at' => $this->signed_at?->toIso8601String(),
            'signed_by' => $this->signed_by,
            'has_pdf' => $this->pdf_path !== null,
            'updated_at' => $this->updated_at->toIso8601String(),
            'technician' => ['id' => $this->user->id, 'name' => $this->user->name],
            'work_order' => [
                'id' => $workOrder->id,
                'code' => $workOrder->code,
                'title' => $workOrder->title,
                'description' => $workOrder->description,
                'client' => [
                    'name' => $workOrder->client->name,
                    'email' => $workOrder->client->email,
                ],
                'type' => [
                    'name' => $workOrder->type->name,
                    'color' => $workOrder->type->color,
                    'mode' => $workOrder->type->mode->value,
                    'fields_schema' => $workOrder->type->fields_schema ?? [],
                ],
            ],
            'boat' => [
                'name' => $boat->name,
                'port' => $boat->port?->name,
                'pontoon' => $boat->pontoon,
                'berth' => $boat->berth,
            ],
            'time_entries' => $this->timeEntries->map(fn (ReportTimeEntry $entry) => [
                'id' => $entry->id,
                'type' => $entry->type->value,
                'type_label' => $entry->type->label(),
                'started_at' => $entry->started_at->format('Y-m-d\TH:i'),
                'ended_at' => $entry->ended_at?->format('Y-m-d\TH:i'),
                'minutes' => $entry->minutes(),
                'vehicle_id' => $entry->vehicle_id,
                'vehicle' => $entry->vehicle?->name,
                'is_driver' => $entry->is_driver,
            ])->values()->all(),
            'materials' => $this->materials->map(fn (ReportMaterial $material) => [
                'id' => $material->id,
                'work_order_material_id' => $material->work_order_material_id,
                'origin' => $material->origin->value,
                'quantity' => (float) $material->quantity,
                'description' => $material->description,
            ])->values()->all(),
            'attachments' => AttachmentResource::collection($this->attachments),
            'logs' => $this->whenLoaded('logs', fn () => $this->logs->map(fn (ReportLog $log) => [
                'id' => $log->id,
                'label' => $log->label(),
                'user' => $log->user?->name,
                'details' => $log->details,
                'created_at' => $log->created_at->toIso8601String(),
            ])->values()->all()),
            'can' => [
                'update' => $user?->can('update', $this->resource) ?? false,
                'submit' => $user?->can('submit', $this->resource) ?? false,
                'sign' => $user?->can('sign', $this->resource) ?? false,
                'reopen' => $user?->can('reopen', $this->resource) ?? false,
            ],
        ];
    }

    /**
     * The report reloaded with everything the page shows.
     */
    public static function forPage(Report $report): self
    {
        return self::make($report->fresh(self::relations()) ?? $report);
    }

    /**
     * The relations the resource reads.
     *
     * @return list<string>
     */
    public static function relations(): array
    {
        return [
            'user:id,name', 'workOrder.client', 'workOrder.type', 'workOrder.boat.port',
            'timeEntries.vehicle:id,name', 'materials', 'attachments.uploader:id,name', 'logs.user:id,name',
        ];
    }
}
