<?php

namespace App\Policies;

use App\Models\ReportTimeEntry;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Auth\Access\Response;

/**
 * Vehicles are part of the configuration: admins only.
 */
class VehiclePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->role->isAdmin();
    }

    public function update(User $user, Vehicle $vehicle): bool
    {
        return $user->role->isAdmin();
    }

    /**
     * A vehicle used in a travel slot stays: the hours report still names it.
     */
    public function delete(User $user, Vehicle $vehicle): Response
    {
        if (! $user->role->isAdmin()) {
            return Response::deny();
        }

        return ReportTimeEntry::query()->where('vehicle_id', $vehicle->id)->exists()
            ? Response::deny(__('This vehicle is used in report time slots and cannot be deleted.'))
            : Response::allow();
    }
}
