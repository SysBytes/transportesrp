<?php

namespace App\Services;

use App\Models\BankAccount;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class BankAccountAccessService
{
    /**
     * Restricts a bank account query to the accounts visible by the given user.
     *
     * @param  Builder<BankAccount>  $query
     * @return Builder<BankAccount>
     */
    public function scopeVisibleForUser(Builder $query, ?User $user): Builder
    {
        if (! $user) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->isAdmin()) {
            return $query;
        }

        return $query->whereHas('users', function (Builder $subQuery) use ($user): void {
            $subQuery->whereKey($user->getKey());
        });
    }

    public function canUserAccessAccount(?User $user, BankAccount $bankAccount): bool
    {
        if (! $user || ! $user->is_active) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $user->bankAccounts()->whereKey($bankAccount->getKey())->exists();
    }
}
