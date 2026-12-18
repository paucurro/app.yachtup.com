<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Requests\Ports\SavePortRequest;
use App\Http\Resources\PortResource;
use App\Models\Port;
use App\Services\GridSort;
use Illuminate\Database\Eloquent\Builder;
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
        $sort = GridSort::fromRequest($request, [
            'name' => 'name',
            'locality' => 'locality',
            'notes' => 'notes',
            'boats_count' => 'boats_count',
        ], default: 'name');

        $ports = Port::query()
            ->withCount('boats')
            ->when($search !== '', fn ($query) => $query->whereAny(['name', 'locality', 'notes'], 'like', "%{$search}%"))
            ->tap(fn (Builder $query) => $sort->apply($query))
            ->paginate(GridSort::PAGE_SIZE)
            ->withQueryString();

        return Inertia::render('ports/Index', [
            'ports' => Inertia::scroll(PortResource::collection($ports)),
            'filters' => ['sort' => $sort->value(), 'search' => $search],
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
