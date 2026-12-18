<?php

namespace App\Policies;

use App\Models\Absence;
use App\Models\AbsenceType;
use App\Models\User;
use Illuminate\Auth\Access\Response;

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

    /**
     * A type already used by absences stays, so their history keeps its meaning.
     */
    public function delete(User $user, AbsenceType $absenceType): Response
    {
        if (! $user->role->isAdmin()) {
            return Response::deny();
        }

        return Absence::query()->where('absence_type_id', $absenceType->id)->exists()
            ? Response::deny(__('This absence type is in use and cannot be deleted.'))
            : Response::allow();
    }
}
