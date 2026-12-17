<?php

namespace App\Http\Resources;

use App\Models\Boat;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Boat
 */
class BoatResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'model' => $this->model,
            'registration' => $this->registration,
            'client_id' => $this->client_id,
            'port_id' => $this->port_id,
            'pontoon' => $this->pontoon,
            'berth' => $this->berth,
            'tech_sheet' => $this->tech_sheet,
            'notes' => $this->notes,
            'client' => $this->whenLoaded('client', fn () => ['id' => $this->client->id, 'name' => $this->client->name]),
            'port' => $this->whenLoaded('port', fn () => $this->port ? ['id' => $this->port->id, 'name' => $this->port->name] : null),
        ];
    }
}
