<?php

namespace App\Policies;

use App\Models\AbsenceType;
use App\Models\User;

/**
 * AbsenceTypes are part of the configuration: admins only.
 */
class AbsenceTypePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->role->isAdmin();
    }

    public function update(User $user, AbsenceType $absenceType): bool
    {
        return $user->role->isAdmin();
    }

    public function delete(User $user, AbsenceType $absenceType): bool
    {
        return $user->role->isAdmin();
    }
}
