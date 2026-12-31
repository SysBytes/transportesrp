<?php

namespace App\Services;

use App\Actions\RegisterTripPaymentAction;
use App\Enums\TripPaymentType;
use App\Models\BankAccount;
use App\Models\Pocket;
use App\Models\Trip;
use App\Models\TripPayment;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

class TripPaymentService
{
    public function __construct(
        protected RegisterTripPaymentAction $registerPaymentAction,
    ) {}

    public function registerPayment(
        Trip $trip,
        BankAccount $bankAccount,
        Pocket $pocket,
        TripPaymentType $paymentType,
        float|string $amount,
        User $actor,
        CarbonInterface|string|null $paymentDate = null,
        ?string $reference = null,
        ?string $receiptPath = null,
        ?string $notes = null,
    ): TripPayment {
        return $this->registerPaymentAction->execute(
            trip: $trip,
            bankAccount: $bankAccount,
            pocket: $pocket,
            paymentType: $paymentType,
            amount: $amount,
            actor: $actor,
            paymentDate: $paymentDate,
            reference: $reference,
            receiptPath: $receiptPath,
            notes: $notes,
        );
    }

    /**
     * Restricts trip payments query to bank accounts assigned to the user.
     *
     * @param  Builder<TripPayment>  $query
     * @return Builder<TripPayment>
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
}
