<?php

namespace App\Policies;

use App\Models\User;

/**
 * Accounts are managed by admins. Nobody is deleted: deactivate instead, to keep their history.
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->role->isAdmin();
    }

    public function update(User $user, User $model): bool
    {
        return $user->role->isAdmin();
    }

    public function sendAccess(User $user, User $model): bool
    {
        return $user->role->isAdmin() && $model->active;
    }
}
