<?php

namespace App\Policies;

use App\Models\TripPayment;
use App\Models\User;
use App\Services\BankAccountAccessService;

class TripPaymentPolicy
{
    public function __construct(
        protected BankAccountAccessService $bankAccountAccessService,
    ) {}

    public function viewAny(User $user): bool
    {
        return (bool) $user->is_active;
    }

    public function view(User $user, TripPayment $tripPayment): bool
    {
        $bankAccount = $tripPayment->relationLoaded('bankAccount')
            ? $tripPayment->bankAccount
            : $tripPayment->bankAccount()->first();

        if (! $bankAccount) {
            return false;
        }

        return $this->bankAccountAccessService->canUserAccessAccount($user, $bankAccount);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, TripPayment $tripPayment): bool
    {
        return false;
    }

    public function delete(User $user, TripPayment $tripPayment): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function forceDelete(User $user, TripPayment $tripPayment): bool
    {
        return false;
    }

    public function restore(User $user, TripPayment $tripPayment): bool
    {
        return false;
    }
}
