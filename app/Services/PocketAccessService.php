<?php

namespace App\Services;

use App\Models\Pocket;
use App\Models\PocketTransaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class PocketAccessService
{
    public function __construct(
        protected BankAccountAccessService $bankAccountAccessService,
    ) {}

    /**
     * Restricts a pocket query to pockets whose bank account is visible to the user.
     *
     * @param  Builder<Pocket>  $query
     * @return Builder<Pocket>
     */
    public function scopeVisibleForUser(Builder $query, ?User $user): Builder
    {
        if (! $user || ! $user->is_active) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->isAdmin()) {
            return $query;
        }

        return $query->whereHas('bankAccount.users', function (Builder $subQuery) use ($user): void {
            $subQuery->whereKey($user->getKey());
        });
    }

    /**
     * Restricts a transaction query to movements whose bank account is visible to the user.
     *
     * @param  Builder<PocketTransaction>  $query
     * @return Builder<PocketTransaction>
     */
    public function scopeTransactionsVisibleForUser(Builder $query, ?User $user): Builder
    {
        if (! $user || ! $user->is_active) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->isAdmin()) {
            return $query;
        }

        return $query->whereHas('bankAccount.users', function (Builder $subQuery) use ($user): void {
            $subQuery->whereKey($user->getKey());
        });
    }

    public function canUserViewPocket(?User $user, Pocket $pocket): bool
    {
        $bankAccount = $pocket->relationLoaded('bankAccount')
            ? $pocket->bankAccount
            : $pocket->bankAccount()->first();

        if (! $bankAccount) {
            return false;
        }

        return $this->bankAccountAccessService->canUserAccessAccount($user, $bankAccount);
    }

    public function canUserOperatePocket(?User $user, Pocket $pocket): bool
    {
        if (! $user || ! $user->is_active) {
            return false;
        }

        if (! $user->isAdmin() && ! $user->isOperador()) {
            return false;
        }

        return $this->canUserViewPocket($user, $pocket);
    }
}
