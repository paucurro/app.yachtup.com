<?php

namespace App\Http\Resources;

use App\Models\DisplayScreen;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * For the admin screen list: includes the secret link.
 *
 * @mixin DisplayScreen
 */
class DisplayScreenResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'default_view' => $this->default_view->value,
            'default_view_label' => $this->default_view->label(),
            'idle_seconds' => $this->idle_seconds,
            'active' => $this->active,
            'url' => $this->url(),
            'last_seen_at' => $this->last_seen_at?->toIso8601String(),
        ];
    }
}
