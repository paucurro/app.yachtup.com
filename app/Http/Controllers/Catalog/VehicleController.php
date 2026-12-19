<?php

namespace App\Http\Controllers\Catalog;

use App\Enums\VehicleType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Vehicles\SaveVehicleRequest;
use App\Http\Resources\VehicleResource;
use App\Models\Vehicle;
use App\Services\GridSort;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class VehicleController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Vehicle::class);

        $sort = GridSort::fromRequest($request, ['name' => 'name', 'plate' => 'plate', 'type' => 'type'], default: 'name');

        $vehicles = Vehicle::query()
            ->tap(fn (Builder $query) => $sort->apply($query))
            ->paginate(GridSort::PAGE_SIZE)
            ->withQueryString();

        return Inertia::render('configuration/Vehicles', [
            'vehicles' => Inertia::scroll(VehicleResource::collection($vehicles)),
            'filters' => ['sort' => $sort->value()],
            'types' => VehicleType::options(),
        ]);
    }

    public function store(SaveVehicleRequest $request): RedirectResponse
    {
        Vehicle::query()->create($request->validated());

        $this->toast(__('Vehicle created.'));

        return back();
    }

    public function update(SaveVehicleRequest $request, Vehicle $vehicle): RedirectResponse
    {
        $vehicle->update($request->validated());

        $this->toast(__('Changes saved.'));

        return back();
    }

    public function destroy(Vehicle $vehicle): RedirectResponse
    {
        $response = Gate::inspect('delete', $vehicle);

        if ($response->denied()) {
            abort_if($response->message() === null, 403);
            $this->toast((string) $response->message(), 'error');

            return back();
        }

        $vehicle->delete();

        $this->toast(__('Vehicle deleted.'));

        return back();
    }
}
