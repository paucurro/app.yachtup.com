<?php

namespace App\Policies;

use App\Models\Client;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ClientPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role->canAccessOffice();
    }

    public function view(User $user, Client $client): bool
    {
        return $user->role->canAccessOffice();
    }

    public function create(User $user): bool
    {
        return $user->role->canAccessOffice();
    }

    public function update(User $user, Client $client): bool
    {
        return $user->role->canAccessOffice();
    }

    public function delete(User $user, Client $client): Response
    {
        if (! $user->role->canAccessOffice()) {
            return Response::deny();
        }

        return $client->boats()->exists()
            ? Response::deny(__('This client has boats. Delete or move them first.'))
            : Response::allow();
    }
}
