<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Vehicle;

class VehiclePolicy
{
    public function viewAny(User $user): bool
    {
        return (bool) $user->is_active;
    }

    public function view(User $user, Vehicle $vehicle): bool
    {
        return (bool) $user->is_active;
    }

    public function create(User $user): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperador());
    }

    public function update(User $user, Vehicle $vehicle): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperador());
    }

    public function delete(User $user, Vehicle $vehicle): bool
    {
        return $user->is_active && $user->isAdmin() && ! $vehicle->trips()->exists();
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
