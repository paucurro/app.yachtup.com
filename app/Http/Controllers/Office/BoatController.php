<?php

namespace App\Http\Controllers\Office;

use App\Http\Controllers\Controller;
use App\Http\Requests\Boats\SaveBoatRequest;
use App\Http\Resources\BoatResource;
use App\Models\Boat;
use App\Models\Client;
use App\Models\Port;
use App\Services\GridSort;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class BoatController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Boat::class);

        $search = trim((string) $request->query('search', ''));
        $portId = $request->integer('port') ?: null;
        $sort = GridSort::fromRequest($request, [
            'name' => 'name',
            'model' => 'model',
            'client' => fn (Builder $query, string $direction) => $query->orderBy(
                Client::query()->select('name')->whereColumn('clients.id', 'boats.client_id'), $direction),
            'mooring' => fn (Builder $query, string $direction) => $query
                ->orderBy(Port::query()->select('name')->whereColumn('ports.id', 'boats.port_id'), $direction)
                ->orderBy('pontoon', $direction)
                ->orderBy('berth', $direction),
        ], default: 'name');

        $boats = Boat::query()
            ->with(['client:id,name', 'port:id,name'])
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->whereAny(['name', 'model', 'registration'], 'like', "%{$search}%")
                ->orWhereHas('client', fn ($query) => $query->where('name', 'like', "%{$search}%"))))
            ->when($portId, fn ($query, int $portId) => $query->where('port_id', $portId))
            ->tap(fn (Builder $query) => $sort->apply($query))
            ->paginate(GridSort::PAGE_SIZE)
            ->withQueryString();

        return Inertia::render('boats/Index', [
            'boats' => Inertia::scroll(BoatResource::collection($boats)),
            'filters' => ['sort' => $sort->value(), 'search' => $search, 'port' => $portId ? (string) $portId : ''],
            'ports' => $this->portOptions(),
        ]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize('create', Boat::class);

        $client = Client::query()->find($request->integer('client'));

        return Inertia::render('boats/Create', [
            'client' => $client ? ['id' => $client->id, 'name' => $client->name] : null,
            'ports' => $this->portOptions(),
        ]);
    }

    public function store(SaveBoatRequest $request): RedirectResponse
    {
        $boat = Boat::query()->create($request->boatData());

        $this->toast(__('Boat created.'));

        return to_route('boats.show', $boat);
    }

    public function show(Boat $boat): Response
    {
        Gate::authorize('view', $boat);

        return Inertia::render('boats/Show', [
            'boat' => BoatResource::make($boat->load(['client', 'port'])),
        ]);
    }

    public function edit(Boat $boat): Response
    {
        Gate::authorize('update', $boat);

        return Inertia::render('boats/Edit', [
            'boat' => BoatResource::make($boat->load(['client', 'port'])),
            'ports' => $this->portOptions(),
        ]);
    }

    public function update(SaveBoatRequest $request, Boat $boat): RedirectResponse
    {
        $boat->update($request->boatData());

        $this->toast(__('Changes saved.'));

        return to_route('boats.show', $boat);
    }

    public function destroy(Boat $boat): RedirectResponse
    {
        Gate::authorize('delete', $boat);

        $boat->delete();

        $this->toast(__('Boat deleted.'));

        return to_route('boats.index');
    }

    /**
     * @return list<array{value: int, label: string}>
     */
    private function portOptions(): array
    {
        $options = Port::query()
            ->orderBy('name')
            ->get(['id', 'name', 'locality'])
            ->map(fn (Port $port) => ['value' => $port->id, 'label' => "{$port->name} ({$port->locality})"]);

        return array_values($options->all());
    }
}
