<?php

namespace App\Http\Resources;

use App\Models\WorkOrderAssignment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin WorkOrderAssignment
 */
class WorkOrderAssignmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'work_order_id' => $this->work_order_id,
            'user_id' => $this->user_id,
            'date' => $this->date->toDateString(),
            'starts_at' => $this->startTime(),
            'ends_at' => $this->endTime(),
            'forced_reason' => $this->forced_reason,
            'forced_by' => $this->whenLoaded('forcer', fn () => $this->forcer?->name),
            'user' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'color' => $this->user->color,
            ]),
            'work_order' => $this->whenLoaded('workOrder', fn () => [
                'id' => $this->workOrder->id,
                'code' => $this->workOrder->code,
                'title' => $this->workOrder->title,
                'boat' => $this->workOrder->relationLoaded('boat') ? $this->workOrder->boat->name : null,
            ]),
        ];
    }
}
