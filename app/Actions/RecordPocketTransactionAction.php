<?php

namespace App\Actions;

use App\Enums\PocketTransactionType;
use App\Exceptions\InsufficientPocketBalanceException;
use App\Exceptions\InvalidLedgerOperationException;
use App\Models\BankAccount;
use App\Models\Pocket;
use App\Models\PocketTransaction;
use App\Models\User;
use App\Services\PocketAccessService;
use Illuminate\Support\Facades\DB;

class RecordPocketTransactionAction
{
    public function __construct(
        protected PocketAccessService $pocketAccessService,
    ) {}

    public function execute(
        Pocket $pocket,
        PocketTransactionType $type,
        float|string $amount,
        User $actor,
        ?string $reference = null,
        ?string $description = null,
        ?string $attachmentPath = null,
        ?int $tripId = null,
    ): PocketTransaction {
        $normalizedAmount = $this->normalizeAmount($amount);

        if ($type === PocketTransactionType::Adjustment) {
            if (bccomp($normalizedAmount, '0.00', 2) === 0) {
                throw new InvalidLedgerOperationException('El monto del ajuste contable debe ser distinto de cero.');
            }
        } elseif (bccomp($normalizedAmount, '0.00', 2) <= 0) {
            throw new InvalidLedgerOperationException('El monto del movimiento debe ser mayor a cero.');
        }

        return DB::transaction(function () use (
            $pocket,
            $type,
            $normalizedAmount,
            $actor,
            $reference,
            $description,
            $attachmentPath,
            $tripId,
        ): PocketTransaction {
            $lockedBankAccount = BankAccount::query()
                ->whereKey($pocket->bank_account_id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedPocket = Pocket::query()
                ->whereKey($pocket->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $lockedPocket->setRelation('bankAccount', $lockedBankAccount);

            if (! $this->pocketAccessService->canUserOperatePocket($actor, $lockedPocket)) {
                throw new InvalidLedgerOperationException(
                    "No tienes permisos para operar el bolsillo \"{$lockedPocket->name}\" en la cuenta {$lockedBankAccount->code}."
                );
            }

            if (! $lockedBankAccount->is_active) {
                throw new InvalidLedgerOperationException(
                    "La cuenta bancaria {$lockedBankAccount->code} se encuentra inactiva."
                );
            }

            if (! $lockedPocket->is_active) {
                throw new InvalidLedgerOperationException(
                    "El bolsillo \"{$lockedPocket->name}\" se encuentra inactivo."
                );
            }

            $signedDelta = $this->resolveSignedDelta($type, $normalizedAmount);

            $balanceBefore = bcadd((string) $lockedPocket->balance, '0', 2);
            $balanceAfter = bcadd($balanceBefore, $signedDelta, 2);

            if (bccomp($balanceAfter, '0.00', 2) < 0) {
                throw InsufficientPocketBalanceException::forPocket(
                    $lockedPocket->name,
                    $balanceBefore,
                    bcsub('0.00', $signedDelta, 2),
                );
            }

            $newBankBalance = bcadd((string) $lockedBankAccount->current_balance, $signedDelta, 2);

            if (bccomp($newBankBalance, '0.00', 2) < 0) {
                throw new InvalidLedgerOperationException(
                    "La cuenta bancaria {$lockedBankAccount->code} no puede quedar con saldo negativo."
                );
            }

            $lockedPocket->update([
                'balance' => $balanceAfter,
            ]);

            $lockedBankAccount->update([
                'current_balance' => $newBankBalance,
            ]);

            return PocketTransaction::query()->create([
                'bank_account_id' => $lockedBankAccount->getKey(),
                'pocket_id' => $lockedPocket->getKey(),
                'type' => $type,
                'amount' => ltrim($signedDelta, '-'),
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'reference' => $reference,
                'description' => $description,
                'attachment_path' => $attachmentPath,
                'trip_id' => $tripId,
                'user_id' => $actor->getKey(),
                'created_at' => now(),
            ]);
        });
    }

    protected function resolveSignedDelta(PocketTransactionType $type, string $normalizedAmount): string
    {
        if ($type === PocketTransactionType::Adjustment) {
            return $normalizedAmount;
        }

        return $type->isInflow()
            ? $normalizedAmount
            : bcmul($normalizedAmount, '-1', 2);
    }

    protected function normalizeAmount(float|string $amount): string
    {
        $raw = trim((string) $amount);

        if (! is_numeric($raw)) {
            throw new InvalidLedgerOperationException('El monto ingresado no es un valor numérico válido.');
        }

        return number_format((float) $raw, 2, '.', '');
    }
}
