<?php

namespace App\Http\Controllers\Catalog;

use App\Enums\VehicleType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Vehicles\SaveVehicleRequest;
use App\Http\Resources\VehicleResource;
use App\Models\Vehicle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class VehicleController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('viewAny', Vehicle::class);

        return Inertia::render('configuration/Vehicles', [
            'vehicles' => VehicleResource::collection(Vehicle::query()->orderBy('name')->get()),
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
        Gate::authorize('delete', $vehicle);

        $vehicle->delete();

        $this->toast(__('Vehicle deleted.'));

        return back();
    }
}
