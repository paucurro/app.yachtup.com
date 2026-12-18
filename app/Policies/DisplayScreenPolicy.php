<?php

namespace App\Policies;

use App\Models\DisplayScreen;
use App\Models\User;

/**
 * Screens are part of the configuration: admins only.
 */
class DisplayScreenPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->role->isAdmin();
    }

    public function update(User $user, DisplayScreen $screen): bool
    {
        return $user->role->isAdmin();
    }

    public function delete(User $user, DisplayScreen $screen): bool
    {
        return $user->role->isAdmin();
    }
}
