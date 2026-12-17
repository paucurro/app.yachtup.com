<?php

namespace App\Http\Controllers\Office;

use App\Http\Controllers\Controller;
use App\Models\Client;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Type-ahead search for client pickers (there may be thousands after a Factusol import).
 */
class ClientLookupController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Client::class);

        $search = trim((string) $request->query('q', ''));

        $clients = Client::query()
            ->when($search !== '', fn ($query) => $query->whereAny(['name', 'tax_id', 'factusol_code'], 'like', "%{$search}%"))
            ->orderBy('name')
            ->limit(20)
            ->get(['id', 'name', 'city'])
            ->map(fn (Client $client) => ['value' => $client->id, 'label' => $client->name, 'detail' => $client->city]);

        return response()->json($clients);
    }
}
