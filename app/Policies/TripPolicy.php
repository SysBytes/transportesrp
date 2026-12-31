<?php

namespace App\Policies;

use App\Models\Trip;
use App\Models\User;

class TripPolicy
{
    public function viewAny(User $user): bool
    {
        return (bool) $user->is_active;
    }

    public function view(User $user, Trip $trip): bool
    {
        return (bool) $user->is_active;
    }

    public function create(User $user): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperador());
    }

    public function update(User $user, Trip $trip): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperador());
    }

    public function delete(User $user, Trip $trip): bool
    {
        return $user->is_active
            && $user->isAdmin()
            && bccomp((string) $trip->total_paid, '0.00', 2) === 0
            && ! $trip->payments()->exists();
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
