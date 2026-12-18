<?php

namespace App\Http\Controllers\Office;

use App\Http\Controllers\Controller;
use App\Models\Boat;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Type-ahead search for boat pickers, optionally limited to one client's boats.
 */
class BoatLookupController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Boat::class);

        $search = trim((string) $request->query('q', ''));
        $clientId = $request->integer('client') ?: null;

        $boats = Boat::query()
            ->with('port:id,name')
            ->when($clientId, fn ($query, int $clientId) => $query->where('client_id', $clientId))
            ->when($search !== '', fn ($query) => $query->whereAny(['name', 'model', 'registration'], 'like', "%{$search}%"))
            ->orderBy('name')
            ->limit(20)
            ->get(['id', 'name', 'model', 'port_id'])
            ->map(fn (Boat $boat) => [
                'value' => $boat->id,
                'label' => $boat->name,
                'detail' => collect([$boat->model, $boat->port?->name])->filter()->implode(' · ') ?: null,
            ]);

        return response()->json($boats);
    }
}
