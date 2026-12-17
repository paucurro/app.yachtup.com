<?php

namespace App\Http\Resources;

use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Client
 */
class ClientResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'tax_id' => $this->tax_id,
            'phone' => $this->phone,
            'email' => $this->email,
            'address' => $this->address,
            'postal_code' => $this->postal_code,
            'city' => $this->city,
            'province' => $this->province,
            'notes' => $this->notes,
            'factusol_code' => $this->factusol_code,
            'contacts' => ClientContactResource::collection($this->whenLoaded('contacts')),
            'boats' => BoatResource::collection($this->whenLoaded('boats')),
            'contacts_count' => $this->whenCounted('contacts'),
        ];
    }
}
