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
     * Reassign or postpone, while the job can still be planned and nobody has started the report.
     */
    public function update(User $user, WorkOrderAssignment $assignment): bool
    {
        return $user->role->canAccessOffice()
            && $assignment->workOrder->canBePlanned()
            && ! $assignment->report()->exists();
    }

    public function delete(User $user, WorkOrderAssignment $assignment): bool
    {
        return $this->update($user, $assignment);
    }

    /**
     * Only the technician planned starts the report, from that day on.
     */
    public function openReport(User $user, WorkOrderAssignment $assignment): bool
    {
        return $assignment->user_id === $user->id
            && ($assignment->report()->exists() || $assignment->canOpenReport());
    }
}
