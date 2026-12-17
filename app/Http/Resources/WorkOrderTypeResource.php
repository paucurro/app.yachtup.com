<?php

namespace App\Http\Resources;

use App\Models\WorkOrderType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin WorkOrderType
 */
class WorkOrderTypeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'color' => $this->color,
            'mode' => $this->mode->value,
            'mode_label' => $this->mode->label(),
            'fields_schema' => $this->fields_schema ?? [],
            'active' => $this->active,
        ];
    }
}
