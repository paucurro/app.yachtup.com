<?php

namespace App\Http\Resources;

use App\Models\Absence;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Absence
 */
class AbsenceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'absence_type_id' => $this->absence_type_id,
            'starts_on' => $this->starts_on->toDateString(),
            'ends_on' => $this->ends_on->toDateString(),
            'half_day' => $this->half_day,
            'days' => $this->days(),
            'notes' => $this->notes,
            'user' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'color' => $this->user->color,
            ]),
            'type' => $this->whenLoaded('type', fn () => [
                'id' => $this->type->id,
                'name' => $this->type->name,
                'color' => $this->type->color,
                'blocks_assignment' => $this->type->blocks_assignment,
            ]),
            'affected_count' => $this->whenHas('affected_count', fn (mixed $count) => (int) $count),
        ];
    }
}
