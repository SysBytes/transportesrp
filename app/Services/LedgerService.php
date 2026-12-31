<?php

namespace App\Services;

use App\Actions\DeleteDepositTransactionAction;
use App\Actions\RecordPocketTransactionAction;
use App\Actions\UpdateDepositTransactionAction;
use App\Enums\PocketTransactionType;
use App\Exceptions\InvalidLedgerOperationException;
use App\Models\BankAccount;
use App\Models\Pocket;
use App\Models\PocketTransaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class LedgerService
{
    public function __construct(
        protected RecordPocketTransactionAction $recordTransaction,
        protected UpdateDepositTransactionAction $updateDepositAction,
        protected DeleteDepositTransactionAction $deleteDepositAction,
        protected PocketAccessService $pocketAccessService,
    ) {}

    public function deposit(
        Pocket $pocket,
        float|string $amount,
        User $actor,
        ?string $reference = null,
        ?string $description = null,
        ?string $attachmentPath = null,
    ): PocketTransaction {
        return DB::transaction(function () use (
            $pocket,
            $amount,
            $actor,
            $reference,
            $description,
            $attachmentPath,
        ): PocketTransaction {
            $transaction = $this->recordTransaction->execute(
                pocket: $pocket,
                type: PocketTransactionType::Deposit,
                amount: $amount,
                actor: $actor,
                reference: $reference,
                description: $description,
                attachmentPath: $attachmentPath,
            );

            $this->assertAccountInvariant((int) $pocket->bank_account_id);

            return $transaction;
        });
    }

    public function updateDeposit(
        PocketTransaction $transaction,
        float|string $amount,
        User $actor,
        ?string $reference = null,
        ?string $description = null,
        ?string $attachmentPath = null,
    ): PocketTransaction {
        $bankAccountId = (int) $transaction->bank_account_id;

        $updated = $this->updateDepositAction->execute(
            transaction: $transaction,
            amount: $amount,
            actor: $actor,
            reference: $reference,
            description: $description,
            attachmentPath: $attachmentPath,
        );

        $this->assertAccountInvariant($bankAccountId);

        return $updated;
    }

    public function deleteDeposit(PocketTransaction $transaction, User $actor): void
    {
        $bankAccountId = (int) $transaction->bank_account_id;

        $this->deleteDepositAction->execute(
            transaction: $transaction,
            actor: $actor,
        );

        $this->assertAccountInvariant($bankAccountId);
    }

    public function withdraw(
        Pocket $pocket,
        float|string $amount,
        User $actor,
        PocketTransactionType $type = PocketTransactionType::Withdrawal,
        ?string $reference = null,
        ?string $description = null,
        ?string $attachmentPath = null,
        ?int $tripId = null,
    ): PocketTransaction {
        if (! $type->isOutflow() || $type === PocketTransactionType::TransferOut) {
            throw new InvalidLedgerOperationException(
                'Tipo de movimiento inválido para un retiro o salida de bolsillo.'
            );
        }

        return DB::transaction(function () use (
            $pocket,
            $amount,
            $actor,
            $type,
            $reference,
            $description,
            $attachmentPath,
            $tripId,
        ): PocketTransaction {
            $transaction = $this->recordTransaction->execute(
                pocket: $pocket,
                type: $type,
                amount: $amount,
                actor: $actor,
                reference: $reference,
                description: $description,
                attachmentPath: $attachmentPath,
                tripId: $tripId,
            );

            $this->assertAccountInvariant((int) $pocket->bank_account_id);

            return $transaction;
        });
    }

    /**
     * Transfers funds atomically between two pockets (same account or across permitted accounts).
     *
     * @return array{out: PocketTransaction, in: PocketTransaction}
     */
    public function transferBetweenPockets(
        Pocket $sourcePocket,
        Pocket $destinationPocket,
        float|string $amount,
        User $actor,
        ?string $reference = null,
        ?string $description = null,
        ?string $attachmentPath = null,
    ): array {
        if ($sourcePocket->getKey() === $destinationPocket->getKey()) {
            throw new InvalidLedgerOperationException(
                'El bolsillo de origen y el bolsillo de destino deben ser diferentes.'
            );
        }

        return DB::transaction(function () use (
            $sourcePocket,
            $destinationPocket,
            $amount,
            $actor,
            $reference,
            $description,
            $attachmentPath,
        ): array {
            $accountIds = array_values(array_unique([
                (int) $sourcePocket->bank_account_id,
                (int) $destinationPocket->bank_account_id,
            ]));
            sort($accountIds);

            $lockedAccounts = BankAccount::query()
                ->whereIn('id', $accountIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $pocketIds = [
                (int) $sourcePocket->getKey(),
                (int) $destinationPocket->getKey(),
            ];
            sort($pocketIds);

            $lockedPockets = Pocket::query()
                ->whereIn('id', $pocketIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $lockedSource = $lockedPockets->get($sourcePocket->getKey());
            $lockedDestination = $lockedPockets->get($destinationPocket->getKey());

            if (! $lockedSource || ! $lockedDestination) {
                throw new InvalidLedgerOperationException('No se encontraron los bolsillos indicados para la transferencia.');
            }

            $sourceAccount = $lockedAccounts->get($lockedSource->bank_account_id);
            $destinationAccount = $lockedAccounts->get($lockedDestination->bank_account_id);

            $lockedSource->setRelation('bankAccount', $sourceAccount);
            $lockedDestination->setRelation('bankAccount', $destinationAccount);

            if (! $this->pocketAccessService->canUserOperatePocket($actor, $lockedSource)) {
                throw new InvalidLedgerOperationException(
                    "No tienes permisos para operar el bolsillo origen \"{$lockedSource->name}\"."
                );
            }

            if (! $this->pocketAccessService->canUserOperatePocket($actor, $lockedDestination)) {
                throw new InvalidLedgerOperationException(
                    "No tienes permisos para operar el bolsillo destino \"{$lockedDestination->name}\"."
                );
            }

            $outDescription = trim(sprintf(
                'Transferencia hacia %s (%s). %s',
                $lockedDestination->name,
                $destinationAccount->code,
                $description ?? '',
            ));

            $inDescription = trim(sprintf(
                'Transferencia desde %s (%s). %s',
                $lockedSource->name,
                $sourceAccount->code,
                $description ?? '',
            ));

            $outTransaction = $this->recordTransaction->execute(
                pocket: $lockedSource,
                type: PocketTransactionType::TransferOut,
                amount: $amount,
                actor: $actor,
                reference: $reference,
                description: $outDescription,
                attachmentPath: $attachmentPath,
            );

            $inTransaction = $this->recordTransaction->execute(
                pocket: $lockedDestination,
                type: PocketTransactionType::TransferIn,
                amount: $amount,
                actor: $actor,
                reference: $reference,
                description: $inDescription,
                attachmentPath: $attachmentPath,
            );

            foreach ($accountIds as $accountId) {
                $this->assertAccountInvariant($accountId);
            }

            return [
                'out' => $outTransaction,
                'in' => $inTransaction,
            ];
        });
    }

    /**
     * Ensures bank_accounts.current_balance matches the exact sum of its pockets.balance.
     */
    public function assertAccountInvariant(int $bankAccountId): void
    {
        $account = BankAccount::query()->findOrFail($bankAccountId);
        $pocketsSum = Pocket::query()
            ->where('bank_account_id', $bankAccountId)
            ->sum('balance');

        $accountBalance = bcadd((string) $account->current_balance, '0', 2);
        $sumNormalized = bcadd((string) $pocketsSum, '0', 2);

        if (bccomp($accountBalance, $sumNormalized, 2) !== 0) {
            throw new InvalidLedgerOperationException(
                "Inconsistencia contable detectada en {$account->code}: saldo de cuenta (\$ {$accountBalance}) no coincide con la suma de bolsillos (\$ {$sumNormalized})."
            );
        }
    }
}
