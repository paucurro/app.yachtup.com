<?php

namespace App\Policies;

use App\Models\Holiday;
use App\Models\User;

/**
 * Holidays are part of the configuration: admins only. Everyone sees them on the calendar.
 */
class HolidayPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->role->isAdmin();
    }

    public function update(User $user, Holiday $holiday): bool
    {
        return $user->role->isAdmin();
    }

    public function delete(User $user, Holiday $holiday): bool
    {
        return $user->role->isAdmin();
    }
}
