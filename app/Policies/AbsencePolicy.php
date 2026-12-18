<?php

namespace App\Policies;

use App\Models\Absence;
use App\Models\User;

/**
 * The office and admins record absences; a technician only sees their own.
 */
class AbsencePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role->canAccessOffice();
    }

    public function view(User $user, Absence $absence): bool
    {
        return $user->role->canAccessOffice() || $absence->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->role->canAccessOffice();
    }

    public function update(User $user, Absence $absence): bool
    {
        return $user->role->canAccessOffice();
    }

    public function delete(User $user, Absence $absence): bool
    {
        return $user->role->canAccessOffice();
    }
}
