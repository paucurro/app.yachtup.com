<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Vehicle;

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

    public function delete(User $user, Vehicle $vehicle): bool
    {
        return $user->role->isAdmin();
    }
}
