<?php

namespace App\Policies;

use App\Models\Boat;
use App\Models\User;

class BoatPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role->canAccessOffice();
    }

    public function view(User $user, Boat $boat): bool
    {
        return $user->role->canAccessOffice();
    }

    public function create(User $user): bool
    {
        return $user->role->canAccessOffice();
    }

    public function update(User $user, Boat $boat): bool
    {
        return $user->role->canAccessOffice();
    }

    public function delete(User $user, Boat $boat): bool
    {
        return $user->role->canAccessOffice();
    }
}
