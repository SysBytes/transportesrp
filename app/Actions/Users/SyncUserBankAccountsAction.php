<?php

namespace App\Actions\Users;

use App\Models\User;

class SyncUserBankAccountsAction
{
    /**
     * Synchronizes the bank accounts assigned to the given user.
     *
     * @param  array<int, int|string>  $bankAccountIds
     */
    public function execute(User $user, array $bankAccountIds): void
    {
        $user->bankAccounts()->sync($bankAccountIds);
    }
}
