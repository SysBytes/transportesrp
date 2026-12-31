<?php

namespace App\Policies;

use App\Models\Client;
use App\Models\User;

class ClientPolicy
{
    public function viewAny(User $user): bool
    {
        return (bool) $user->is_active;
    }

    public function view(User $user, Client $client): bool
    {
        return (bool) $user->is_active;
    }

    public function create(User $user): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperador());
    }

    public function update(User $user, Client $client): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperador());
    }

    public function delete(User $user, Client $client): bool
    {
        return $user->is_active
            && $user->isAdmin()
            && ! $client->pockets()->exists()
            && ! $client->trips()->exists();
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
