<?php

namespace App\Services;

use App\Enums\PocketTransactionType;
use App\Models\BankAccount;
use App\Models\PocketTransaction;

class LedgerReconciliationService
{
    /**
     * Audits bank_accounts.current_balance vs SUM(pockets.balance) vs pocket_transactions ledger chain.
     *
     * @return array{
     *     is_healthy: bool,
     *     account_found: bool,
     *     accounts: array<int, array{
     *         code: string,
     *         name: string,
     *         account_balance: string,
     *         pockets_sum: string,
     *         ledger_sum: string,
     *         delta_account_vs_pockets: string,
     *         delta_pockets_vs_ledger: string,
     *         chain_errors: int,
     *         is_ok: bool,
     *     }>,
     *     discrepant_pockets: array<int, array{
     *         account_code: string,
     *         pocket_id: int,
     *         pocket_name: string,
     *         pocket_balance: string,
     *         ledger_balance: string,
     *         delta: string,
     *         chain_valid: bool,
     *         broken_transaction_id: ?int,
     *     }>
     * }
     */
    public function audit(?string $accountCode = null): array
    {
        $query = BankAccount::query()
            ->with([
                'pockets' => fn ($q) => $q->orderBy('id'),
            ])
            ->orderBy('code');

        if ($accountCode !== null && trim($accountCode) !== '') {
            $query->where('code', mb_strtoupper(trim($accountCode)));
        }

        $accounts = $query->get();

        if ($accountCode !== null && trim($accountCode) !== '' && $accounts->isEmpty()) {
            return [
                'is_healthy' => false,
                'account_found' => false,
                'accounts' => [],
                'discrepant_pockets' => [],
            ];
        }

        $accountReports = [];
        $discrepantPockets = [];
        $isHealthy = true;

        foreach ($accounts as $account) {
            $accountBalance = bcadd((string) $account->current_balance, '0', 2);
            $pocketsSum = '0.00';
            $ledgerSum = '0.00';
            $chainErrors = 0;

            foreach ($account->pockets as $pocket) {
                $pocketBalance = bcadd((string) $pocket->balance, '0', 2);
                $pocketsSum = bcadd($pocketsSum, $pocketBalance, 2);

                $transactions = PocketTransaction::query()
                    ->where('pocket_id', $pocket->getKey())
                    ->orderBy('created_at')
                    ->orderBy('id')
                    ->get();

                $running = '0.00';
                $chainValid = true;
                $brokenTxId = null;

                foreach ($transactions as $tx) {
                    $delta = $this->resolveSignedDelta($tx);
                    $expectedBefore = $running;
                    $expectedAfter = bcadd($running, $delta, 2);

                    $actualBefore = bcadd((string) $tx->balance_before, '0', 2);
                    $actualAfter = bcadd((string) $tx->balance_after, '0', 2);

                    if ($actualBefore !== $expectedBefore || $actualAfter !== $expectedAfter) {
                        $chainValid = false;
                        $brokenTxId ??= (int) $tx->getKey();
                    }

                    $running = $expectedAfter;
                }

                $ledgerSum = bcadd($ledgerSum, $running, 2);
                $pocketDelta = bcsub($pocketBalance, $running, 2);

                if (! $chainValid) {
                    $chainErrors++;
                }

                if (! $chainValid || bccomp($pocketDelta, '0.00', 2) !== 0) {
                    $discrepantPockets[] = [
                        'account_code' => $account->code,
                        'pocket_id' => (int) $pocket->getKey(),
                        'pocket_name' => $pocket->name,
                        'pocket_balance' => $pocketBalance,
                        'ledger_balance' => $running,
                        'delta' => $pocketDelta,
                        'chain_valid' => $chainValid,
                        'broken_transaction_id' => $brokenTxId,
                    ];
                }
            }

            $deltaAccountVsPockets = bcsub($accountBalance, $pocketsSum, 2);
            $deltaPocketsVsLedger = bcsub($pocketsSum, $ledgerSum, 2);

            $accountOk = bccomp($deltaAccountVsPockets, '0.00', 2) === 0
                && bccomp($deltaPocketsVsLedger, '0.00', 2) === 0
                && $chainErrors === 0;

            if (! $accountOk) {
                $isHealthy = false;
            }

            $accountReports[] = [
                'code' => $account->code,
                'name' => $account->name,
                'account_balance' => $accountBalance,
                'pockets_sum' => $pocketsSum,
                'ledger_sum' => $ledgerSum,
                'delta_account_vs_pockets' => $deltaAccountVsPockets,
                'delta_pockets_vs_ledger' => $deltaPocketsVsLedger,
                'chain_errors' => $chainErrors,
                'is_ok' => $accountOk,
            ];
        }

        return [
            'is_healthy' => $isHealthy,
            'account_found' => true,
            'accounts' => $accountReports,
            'discrepant_pockets' => $discrepantPockets,
        ];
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
