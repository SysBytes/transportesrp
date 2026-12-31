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

class DeleteDepositTransactionAction
{
    public function __construct(
        protected PocketLedgerRecalculationService $recalculationService,
    ) {}

    public function execute(PocketTransaction $transaction, User $actor): void
    {
        if (! $actor->is_active || ! $actor->isAdmin()) {
            throw new InvalidLedgerOperationException('Solo los usuarios administradores pueden eliminar depósitos.');
        }

        $attachmentToDelete = null;

        DB::transaction(function () use ($transaction, &$attachmentToDelete): void {
            $lockedTransaction = PocketTransaction::query()
                ->whereKey($transaction->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedTransaction->type !== PocketTransactionType::Deposit) {
                throw new InvalidLedgerOperationException('Solo los movimientos de tipo Depósito pueden ser eliminados.');
            }

            $lockedAccount = BankAccount::query()
                ->whereKey($lockedTransaction->bank_account_id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedPocket = Pocket::query()
                ->whereKey($lockedTransaction->pocket_id)
                ->lockForUpdate()
                ->firstOrFail();

            $attachmentToDelete = $lockedTransaction->attachment_path;

            PocketTransaction::allowControlledMutation(function () use ($lockedTransaction): void {
                $lockedTransaction->delete();
            });

            $this->recalculationService->recalculateLockedPocketAndAccount($lockedPocket, $lockedAccount);
        });

        if (
            filled($attachmentToDelete)
            && ! PocketTransaction::query()->where('attachment_path', $attachmentToDelete)->exists()
        ) {
            Storage::disk('public')->delete($attachmentToDelete);
        }
    }
}
