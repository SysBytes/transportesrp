<?php

namespace App\Actions;

use App\Enums\TripPaymentType;
use App\Enums\TripStatus;
use App\Exceptions\InvalidTripOperationException;
use App\Models\BankAccount;
use App\Models\Pocket;
use App\Models\Trip;
use App\Models\TripPayment;
use App\Models\User;
use App\Services\LedgerService;
use App\Services\PocketAccessService;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class RegisterTripPaymentAction
{
    public function __construct(
        protected LedgerService $ledgerService,
        protected PocketAccessService $pocketAccessService,
    ) {}

    public function execute(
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
        $normalizedAmount = $this->normalizeAmount($amount);

        if (bccomp($normalizedAmount, '0.00', 2) <= 0) {
            throw new InvalidTripOperationException('El monto del pago debe ser mayor a cero.');
        }

        return DB::transaction(function () use (
            $trip,
            $bankAccount,
            $pocket,
            $paymentType,
            $normalizedAmount,
            $actor,
            $paymentDate,
            $reference,
            $receiptPath,
            $notes,
        ): TripPayment {
            $lockedTrip = Trip::query()
                ->with('vehicle')
                ->whereKey($trip->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $lockedAccount = BankAccount::query()
                ->whereKey($bankAccount->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $lockedPocket = Pocket::query()
                ->whereKey($pocket->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $lockedPocket->setRelation('bankAccount', $lockedAccount);

            if (! $this->pocketAccessService->canUserOperatePocket($actor, $lockedPocket)) {
                throw new InvalidTripOperationException(
                    "No tienes permisos para registrar pagos desde la cuenta bancaria {$lockedAccount->code}."
                );
            }

            if ((int) $lockedPocket->bank_account_id !== (int) $lockedAccount->getKey()) {
                throw new InvalidTripOperationException(
                    "El bolsillo \"{$lockedPocket->name}\" no pertenece a la cuenta bancaria {$lockedAccount->code}."
                );
            }

            if (! $lockedTrip->status->canReceivePayments()) {
                throw new InvalidTripOperationException(
                    "El viaje {$lockedTrip->trip_code} se encuentra en estado \"{$lockedTrip->status->getLabel()}\" y no admite nuevos pagos."
                );
            }

            $paidSoFarRaw = TripPayment::query()
                ->where('trip_id', $lockedTrip->getKey())
                ->sum('amount');

            $paidSoFar = bcadd((string) $paidSoFarRaw, '0', 2);
            $freightValue = bcadd((string) $lockedTrip->freight_value, '0', 2);
            $currentBalanceDue = bcsub($freightValue, $paidSoFar, 2);

            if (bccomp($normalizedAmount, $currentBalanceDue, 2) > 0) {
                $attempted = number_format((float) $normalizedAmount, 2, ',', '.');
                $pending = number_format((float) $currentBalanceDue, 2, ',', '.');

                throw new InvalidTripOperationException(
                    "El monto (\$ {$attempted} COP) supera el saldo pendiente del viaje {$lockedTrip->trip_code} (\$ {$pending} COP)."
                );
            }

            if (
                $paymentType === TripPaymentType::LiquidacionFinal
                && bccomp($normalizedAmount, $currentBalanceDue, 2) !== 0
            ) {
                $pending = number_format((float) $currentBalanceDue, 2, ',', '.');

                throw new InvalidTripOperationException(
                    "Para una Liquidación Final el monto debe ser exactamente el saldo pendiente (\$ {$pending} COP). Para montos menores usa Adelanto o Abono Parcial."
                );
            }

            $description = trim(sprintf(
                'Viaje %s · Placa %s (%s). %s',
                $lockedTrip->trip_code,
                $lockedTrip->vehicle->plate,
                $paymentType->getLabel(),
                $notes ?? '',
            ));

            $pocketTransaction = $this->ledgerService->withdraw(
                pocket: $lockedPocket,
                amount: $normalizedAmount,
                actor: $actor,
                type: $paymentType->toLedgerTransactionType(),
                reference: $reference,
                description: $description,
                attachmentPath: $receiptPath,
                tripId: (int) $lockedTrip->getKey(),
            );

            $payment = TripPayment::query()->create([
                'trip_id' => $lockedTrip->getKey(),
                'vehicle_id' => $lockedTrip->vehicle_id,
                'bank_account_id' => $lockedAccount->getKey(),
                'pocket_id' => $lockedPocket->getKey(),
                'pocket_transaction_id' => $pocketTransaction->getKey(),
                'payment_type' => $paymentType,
                'amount' => $normalizedAmount,
                'payment_date' => $paymentDate ?? now()->toDateString(),
                'reference' => $reference,
                'receipt_path' => $receiptPath,
                'notes' => $notes,
                'user_id' => $actor->getKey(),
            ]);

            $newTotalPaid = bcadd($paidSoFar, $normalizedAmount, 2);
            $newBalanceDue = bcsub($freightValue, $newTotalPaid, 2);
            $newStatus = bccomp($newBalanceDue, '0.00', 2) === 0
                ? TripStatus::Liquidado
                : TripStatus::ConAdelanto;

            $lockedTrip->update([
                'total_paid' => $newTotalPaid,
                'balance_due' => $newBalanceDue,
                'status' => $newStatus,
            ]);

            return $payment;
        });
    }

    protected function normalizeAmount(float|string $amount): string
    {
        $raw = trim((string) $amount);

        if (! is_numeric($raw)) {
            throw new InvalidTripOperationException('El monto ingresado no es un valor numérico válido.');
        }

        return number_format((float) $raw, 2, '.', '');
    }
}
