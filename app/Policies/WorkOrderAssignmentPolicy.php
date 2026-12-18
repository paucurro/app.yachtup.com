<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WorkOrderAssignment;

class WorkOrderAssignmentPolicy
{
    /**
     * The office sees every assignment; a technician only their own.
     */
    public function view(User $user, WorkOrderAssignment $assignment): bool
    {
        return $user->role->canAccessOffice() || $assignment->user_id === $user->id;
    }

    /**
     * Reassign or postpone, while the job can still be planned.
     */
    public function update(User $user, WorkOrderAssignment $assignment): bool
    {
        return $user->role->canAccessOffice() && $assignment->workOrder->canBePlanned();
    }

    public function delete(User $user, WorkOrderAssignment $assignment): bool
    {
        return $user->role->canAccessOffice() && $assignment->workOrder->canBePlanned();
    }
}
