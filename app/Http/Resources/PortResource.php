<?php

namespace App\Http\Resources;

use App\Models\Port;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Port
 */
class PortResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'locality' => $this->locality,
            'notes' => $this->notes,
            'boats_count' => $this->whenCounted('boats'),
        ];
    }
}
