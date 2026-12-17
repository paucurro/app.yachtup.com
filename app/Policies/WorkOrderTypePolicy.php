<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WorkOrderType;

/**
 * Job types are part of the configuration: admins only.
 */
class WorkOrderTypePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->role->isAdmin();
    }

    public function update(User $user, WorkOrderType $workOrderType): bool
    {
        return $user->role->isAdmin();
    }

    public function delete(User $user, WorkOrderType $workOrderType): bool
    {
        return $user->role->isAdmin();
    }
}
