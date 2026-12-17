<?php

namespace App\Policies;

use App\Models\Port;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Ports are operational data: office staff keep them up to date.
 */
class PortPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role->canAccessOffice();
    }

    public function create(User $user): bool
    {
        return $user->role->canAccessOffice();
    }

    public function update(User $user, Port $port): bool
    {
        return $user->role->canAccessOffice();
    }

    public function delete(User $user, Port $port): Response
    {
        if (! $user->role->canAccessOffice()) {
            return Response::deny();
        }

        return $port->boats()->exists()
            ? Response::deny(__('Boats are moored in this port. Move them to another port first.'))
            : Response::allow();
    }
}
