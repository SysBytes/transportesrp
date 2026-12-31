<?php

namespace App\Actions;

use App\Enums\PocketTransactionType;
use App\Exceptions\InvalidLedgerOperationException;
use App\Models\BankAccount;
use App\Models\Pocket;
use App\Models\PocketTransaction;
use App\Models\User;
use App\Services\PocketLedgerRecalculationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class UpdateDepositTransactionAction
{
    public function __construct(
        protected PocketLedgerRecalculationService $recalculationService,
    ) {}

    public function execute(
        PocketTransaction $transaction,
        float|string $amount,
        User $actor,
        ?string $reference = null,
        ?string $description = null,
        ?string $attachmentPath = null,
    ): PocketTransaction {
        if (! $actor->is_active || ! $actor->isAdmin()) {
            throw new InvalidLedgerOperationException('Solo los usuarios administradores pueden editar depósitos.');
        }

        $normalizedAmount = $this->normalizeAmount($amount);

        if (bccomp($normalizedAmount, '0.00', 2) <= 0) {
            throw new InvalidLedgerOperationException('El monto del depósito debe ser mayor a cero.');
        }

        $oldAttachment = null;

        $updated = DB::transaction(function () use (
            $transaction,
            $normalizedAmount,
            $reference,
            $description,
            $attachmentPath,
            &$oldAttachment,
        ): PocketTransaction {
            $lockedTransaction = PocketTransaction::query()
                ->whereKey($transaction->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedTransaction->type !== PocketTransactionType::Deposit) {
                throw new InvalidLedgerOperationException('Solo los movimientos de tipo Depósito pueden ser editados.');
            }

            $lockedAccount = BankAccount::query()
                ->whereKey($lockedTransaction->bank_account_id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedPocket = Pocket::query()
                ->whereKey($lockedTransaction->pocket_id)
                ->lockForUpdate()
                ->firstOrFail();

            $oldAttachment = $lockedTransaction->attachment_path;

            PocketTransaction::allowControlledMutation(function () use (
                $lockedTransaction,
                $normalizedAmount,
                $reference,
                $description,
                $attachmentPath,
            ): void {
                $lockedTransaction->update([
                    'amount' => $normalizedAmount,
                    'reference' => $reference,
                    'description' => $description,
                    'attachment_path' => $attachmentPath,
                ]);
            });

            $this->recalculationService->recalculateLockedPocketAndAccount($lockedPocket, $lockedAccount);

            return $lockedTransaction->fresh();
        });

        if (
            filled($oldAttachment)
            && $oldAttachment !== $attachmentPath
            && ! PocketTransaction::query()->where('attachment_path', $oldAttachment)->exists()
        ) {
            Storage::disk('public')->delete($oldAttachment);
        }

        return $updated;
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
