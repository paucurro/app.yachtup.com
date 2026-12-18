<?php

namespace App\Policies;

use App\Enums\WorkOrderStatus;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Auth\Access\Response;

class WorkOrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role->canAccessOffice();
    }

    public function view(User $user, WorkOrder $workOrder): bool
    {
        return $user->role->canAccessOffice();
    }

    public function create(User $user): bool
    {
        return $user->role->canAccessOffice();
    }

    public function update(User $user, WorkOrder $workOrder): bool
    {
        return $user->role->canAccessOffice();
    }

    /**
     * Moving a job one step forward or back is an office task.
     */
    public function changeStatus(User $user, WorkOrder $workOrder): bool
    {
        return $user->role->canAccessOffice();
    }

    /**
     * Technicians are planned by the office while the job is not finished.
     */
    public function plan(User $user, WorkOrder $workOrder): bool
    {
        return $user->role->canAccessOffice() && $workOrder->canBePlanned();
    }

    /**
     * Only jobs nobody has started can be deleted; the rest keep their history.
     */
    public function delete(User $user, WorkOrder $workOrder): Response
    {
        if (! $user->role->canAccessOffice()) {
            return Response::deny();
        }

        return $workOrder->status === WorkOrderStatus::Pending
            ? Response::allow()
            : Response::deny(__('Only pending jobs can be deleted.'));
    }
}
