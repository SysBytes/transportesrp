<?php

namespace App\Services;

use App\Enums\PocketTransactionType;
use App\Exceptions\InsufficientPocketBalanceException;
use App\Models\BankAccount;
use App\Models\Pocket;
use App\Models\PocketTransaction;

class PocketLedgerRecalculationService
{
    /**
     * Replays all transactions of a locked pocket chronologically, updating
     * balance_before/balance_after, pocket.balance, and bank_account.current_balance.
     *
     * Throws InsufficientPocketBalanceException if any point in history drops below 0.
     */
    public function recalculateLockedPocketAndAccount(Pocket $lockedPocket, BankAccount $lockedAccount): void
    {
        $transactions = PocketTransaction::query()
            ->where('pocket_id', $lockedPocket->getKey())
            ->orderBy('created_at')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $runningBalance = '0.00';

        PocketTransaction::allowControlledMutation(function () use ($transactions, $lockedPocket, &$runningBalance): void {
            foreach ($transactions as $transaction) {
                $signedDelta = $this->resolveSignedDelta($transaction);
                $newBefore = $runningBalance;
                $newAfter = bcadd($runningBalance, $signedDelta, 2);

                if (bccomp($newAfter, '0.00', 2) < 0) {
                    throw InsufficientPocketBalanceException::forPocket(
                        $lockedPocket->name,
                        $newBefore,
                        ltrim($signedDelta, '-'),
                    );
                }

                $currentBefore = bcadd((string) $transaction->balance_before, '0', 2);
                $currentAfter = bcadd((string) $transaction->balance_after, '0', 2);

                if ($currentBefore !== $newBefore || $currentAfter !== $newAfter) {
                    $transaction->update([
                        'balance_before' => $newBefore,
                        'balance_after' => $newAfter,
                    ]);
                }

                $runningBalance = $newAfter;
            }
        });

        $lockedPocket->update([
            'balance' => $runningBalance,
        ]);

        $accountTotalRaw = Pocket::query()
            ->where('bank_account_id', $lockedAccount->getKey())
            ->sum('balance');

        $lockedAccount->update([
            'current_balance' => bcadd((string) $accountTotalRaw, '0', 2),
        ]);
    }

    protected function resolveSignedDelta(PocketTransaction $transaction): string
    {
        $amount = bcadd((string) $transaction->amount, '0', 2);

        if ($transaction->type === PocketTransactionType::Adjustment) {
            $originalDelta = bcsub(
                bcadd((string) $transaction->balance_after, '0', 2),
                bcadd((string) $transaction->balance_before, '0', 2),
                2,
            );

            return bccomp($originalDelta, '0.00', 2) < 0
                ? bcmul($amount, '-1', 2)
                : $amount;
        }

        return $transaction->type->isInflow()
            ? $amount
            : bcmul($amount, '-1', 2);
    }
}
