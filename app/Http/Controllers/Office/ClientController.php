<?php

namespace App\Http\Controllers\Office;

use App\Actions\Clients\SaveClient;
use App\Http\Controllers\Controller;
use App\Http\Requests\Clients\SaveClientRequest;
use App\Http\Resources\ClientResource;
use App\Models\Client;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ClientController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Client::class);

        $search = trim((string) $request->query('search', ''));

        $clients = Client::query()
            ->withCount('contacts')
            ->when($search !== '', fn ($query) => $query->whereAny(
                ['name', 'tax_id', 'phone', 'email', 'city', 'factusol_code'],
                'like',
                "%{$search}%",
            ))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('clients/Index', [
            'clients' => ClientResource::collection($clients),
            'filters' => ['search' => $search],
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Client::class);

        return Inertia::render('clients/Create');
    }

    public function store(SaveClientRequest $request, SaveClient $saveClient): RedirectResponse
    {
        $client = $saveClient->handle($request->validated());

        $this->toast(__('Client created.'));

        return to_route('clients.show', $client);
    }

    public function show(Client $client): Response
    {
        Gate::authorize('view', $client);

        return Inertia::render('clients/Show', [
            'client' => ClientResource::make($client->load(['contacts', 'boats.port'])),
        ]);
    }

    public function edit(Client $client): Response
    {
        Gate::authorize('update', $client);

        return Inertia::render('clients/Edit', [
            'client' => ClientResource::make($client->load('contacts')),
        ]);
    }

    public function update(SaveClientRequest $request, Client $client, SaveClient $saveClient): RedirectResponse
    {
        $saveClient->handle($request->validated(), $client);

        $this->toast(__('Changes saved.'));

        return to_route('clients.show', $client);
    }

    public function destroy(Client $client): RedirectResponse
    {
        $response = Gate::inspect('delete', $client);

        if ($response->denied()) {
            abort_if($response->message() === null, 403);
            $this->toast((string) $response->message(), 'error');

            return back();
        }

        $client->delete();

        $this->toast(__('Client deleted.'));

        return to_route('clients.index');
    }
}
