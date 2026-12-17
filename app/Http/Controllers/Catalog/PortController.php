<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Requests\Ports\SavePortRequest;
use App\Http\Resources\PortResource;
use App\Models\Port;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class PortController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Port::class);

        $search = trim((string) $request->query('search', ''));

        $ports = Port::query()
            ->withCount('boats')
            ->when($search !== '', fn ($query) => $query->whereAny(['name', 'locality', 'notes'], 'like', "%{$search}%"))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('ports/Index', [
            'ports' => PortResource::collection($ports),
            'filters' => ['search' => $search],
        ]);
    }

    public function store(SavePortRequest $request): RedirectResponse
    {
        Port::query()->create($request->validated());

        $this->toast(__('Port created.'));

        return back();
    }

    public function update(SavePortRequest $request, Port $port): RedirectResponse
    {
        $port->update($request->validated());

        $this->toast(__('Changes saved.'));

        return back();
    }

    public function destroy(Port $port): RedirectResponse
    {
        $response = Gate::inspect('delete', $port);

        if ($response->denied()) {
            abort_if($response->message() === null, 403);
            $this->toast((string) $response->message(), 'error');

            return back();
        }

        $port->delete();

        $this->toast(__('Port deleted.'));

        return back();
    }
}
