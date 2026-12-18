<?php

namespace App\Http\Resources;

use App\Enums\WorkOrderStatus;
use App\Models\Report;
use App\Models\WorkOrder;
use App\Models\WorkOrderMaterial;
use App\Models\WorkOrderStatusChange;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin WorkOrder
 */
class WorkOrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'title' => $this->title,
            'description' => $this->description,
            'client_id' => $this->client_id,
            'boat_id' => $this->boat_id,
            'work_order_type_id' => $this->work_order_type_id,
            'status' => $this->statusData($this->status),
            'previous_status' => $this->status->previous() ? $this->statusData($this->status->previous()) : null,
            'next_status' => $this->status->next() ? $this->statusData($this->status->next()) : null,
            'created_at' => $this->created_at->toIso8601String(),
            'invoice_number' => $this->invoice_number,
            'invoiced_on' => $this->invoiced_on?->toDateString(),
            'invoiced_amount' => $this->invoiced_amount === null ? null : (float) $this->invoiced_amount,
            'paid_on' => $this->paid_on?->toDateString(),
            'finished_at' => $this->whenHas('finished_at', fn ($value) => $value ? CarbonImmutable::parse($value)->toIso8601String() : null),
            'worked_minutes' => $this->whenHas('worked_minutes', fn ($value) => (int) $value),
            'reports_count' => $this->whenCounted('reports'),
            'unsigned_reports_count' => $this->whenHas('unsigned_reports_count', fn ($value) => (int) $value),
            'client' => $this->whenLoaded('client', fn () => ['id' => $this->client->id, 'name' => $this->client->name]),
            'boat' => $this->whenLoaded('boat', fn () => [
                'id' => $this->boat->id,
                'name' => $this->boat->name,
                'port' => $this->boat->relationLoaded('port') ? $this->boat->port?->name : null,
            ]),
            'type' => $this->whenLoaded('type', fn () => [
                'id' => $this->type->id,
                'name' => $this->type->name,
                'color' => $this->type->color,
            ]),
            'creator' => $this->whenLoaded('creator', fn () => $this->creator?->name),
            'materials' => $this->whenLoaded('materials', fn () => $this->materials->map(fn (WorkOrderMaterial $material) => [
                'id' => $material->id,
                'quantity' => (float) $material->quantity,
                'description' => $material->description,
            ])->values()->all()),
            'attachments' => AttachmentResource::collection($this->whenLoaded('attachments')),
            'reports' => $this->whenLoaded('reports', fn () => $this->reports->map(fn (Report $report) => [
                'id' => $report->id,
                'date' => $report->date->toDateString(),
                'technician' => $report->user->name,
                'status' => ['value' => $report->status->value, 'label' => $report->status->label(), 'tone' => $report->status->tone()],
                'signed_by' => $report->signed_by,
            ])->values()->all()),
            'assignments' => WorkOrderAssignmentResource::collection($this->whenLoaded('assignments')),
            'status_changes' => $this->whenLoaded('statusChanges', fn () => $this->statusChanges
                ->map(fn (WorkOrderStatusChange $change) => [
                    'id' => $change->id,
                    'from' => $change->from_status ? $this->statusData($change->from_status) : null,
                    'to' => $this->statusData($change->to_status),
                    'user' => $change->user?->name,
                    'automatic' => $change->automatic,
                    'created_at' => $change->created_at->toIso8601String(),
                ])
                ->values()
                ->all()),
        ];
    }

    /**
     * @return array{value: string, label: string, tone: string}
     */
    private function statusData(WorkOrderStatus $status): array
    {
        return ['value' => $status->value, 'label' => $status->label(), 'tone' => $status->tone()];
    }
}
