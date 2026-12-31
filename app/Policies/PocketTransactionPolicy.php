<?php

namespace App\Policies;

use App\Models\PocketTransaction;
use App\Models\User;
use App\Services\BankAccountAccessService;

class PocketTransactionPolicy
{
    public function __construct(
        protected BankAccountAccessService $bankAccountAccessService,
    ) {}

    public function viewAny(User $user): bool
    {
        return (bool) $user->is_active;
    }

    public function view(User $user, PocketTransaction $pocketTransaction): bool
    {
        $bankAccount = $pocketTransaction->relationLoaded('bankAccount')
            ? $pocketTransaction->bankAccount
            : $pocketTransaction->bankAccount()->first();

        if (! $bankAccount) {
            return false;
        }

        return $this->bankAccountAccessService->canUserAccessAccount($user, $bankAccount);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, PocketTransaction $pocketTransaction): bool
    {
        return false;
    }

    public function delete(User $user, PocketTransaction $pocketTransaction): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function forceDelete(User $user, PocketTransaction $pocketTransaction): bool
    {
        return false;
    }

    public function restore(User $user, PocketTransaction $pocketTransaction): bool
    {
        return false;
    }
}
