<?php

namespace App\Http\Resources;

use App\Models\WorkOrderAssignment;
use App\Models\WorkOrderMaterial;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An assignment as the technician sees it: where to go, what to do and how the report is going.
 *
 * @mixin WorkOrderAssignment
 */
class MyAssignmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $workOrder = $this->workOrder;
        $boat = $workOrder->boat;

        return [
            'id' => $this->id,
            'date' => $this->date->toDateString(),
            'starts_at' => $this->startTime(),
            'ends_at' => $this->endTime(),
            'work_order' => [
                'id' => $workOrder->id,
                'code' => $workOrder->code,
                'title' => $workOrder->title,
                'description' => $this->when($this->detailed(), $workOrder->description),
                'client' => $workOrder->relationLoaded('client') ? $workOrder->client->name : null,
                'type' => $workOrder->relationLoaded('type') ? [
                    'name' => $workOrder->type->name,
                    'color' => $workOrder->type->color,
                ] : null,
                'materials' => $this->when($workOrder->relationLoaded('materials'), fn () => $workOrder->materials
                    ->map(fn (WorkOrderMaterial $material) => [
                        'id' => $material->id,
                        'quantity' => (float) $material->quantity,
                        'description' => $material->description,
                    ])->values()->all()),
                'attachments' => $this->when($workOrder->relationLoaded('attachments'), fn () => AttachmentResource::collection($workOrder->attachments)),
            ],
            'boat' => [
                'name' => $boat->name,
                'model' => $boat->model,
                'registration' => $boat->registration,
                'port' => $boat->relationLoaded('port') ? $boat->port?->name : null,
                'pontoon' => $boat->pontoon,
                'berth' => $boat->berth,
                'notes' => $this->when($this->detailed(), $boat->notes),
                'tech_sheet' => $this->when($this->detailed(), $boat->tech_sheet),
            ],
            'report' => $this->whenLoaded('report', fn () => $this->report ? [
                'id' => $this->report->id,
                'status' => [
                    'value' => $this->report->status->value,
                    'label' => $this->report->status->label(),
                    'tone' => $this->report->status->tone(),
                ],
            ] : null),
            'can_open_report' => $this->canOpenReport(),
        ];
    }

    /**
     * The detail page also gets the description, the boat's notes and its technical sheet.
     */
    private function detailed(): bool
    {
        return $this->workOrder->relationLoaded('materials');
    }
}
