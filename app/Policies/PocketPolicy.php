<?php

namespace App\Policies;

use App\Models\Pocket;
use App\Models\User;
use App\Services\PocketAccessService;

class PocketPolicy
{
    public function __construct(
        protected PocketAccessService $accessService,
    ) {}

    public function viewAny(User $user): bool
    {
        return (bool) $user->is_active;
    }

    public function view(User $user, Pocket $pocket): bool
    {
        return $this->accessService->canUserViewPocket($user, $pocket);
    }

    public function create(User $user): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperador());
    }

    public function update(User $user, Pocket $pocket): bool
    {
        return $this->accessService->canUserOperatePocket($user, $pocket);
    }

    public function delete(User $user, Pocket $pocket): bool
    {
        return $user->is_active
            && $user->isAdmin()
            && bccomp((string) $pocket->balance, '0.00', 2) === 0
            && ! $pocket->transactions()->exists();
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
