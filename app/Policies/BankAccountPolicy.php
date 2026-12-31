<?php

namespace App\Policies;

use App\Models\BankAccount;
use App\Models\User;
use App\Services\BankAccountAccessService;

class BankAccountPolicy
{
    public function __construct(
        protected BankAccountAccessService $accessService,
    ) {}

    public function viewAny(User $user): bool
    {
        return (bool) $user->is_active;
    }

    public function view(User $user, BankAccount $bankAccount): bool
    {
        return $this->accessService->canUserAccessAccount($user, $bankAccount);
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    public function update(User $user, BankAccount $bankAccount): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    public function delete(User $user, BankAccount $bankAccount): bool
    {
        return $user->is_active
            && $user->isAdmin()
            && ! $bankAccount->pockets()->exists()
            && ! $bankAccount->pocketTransactions()->exists();
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
