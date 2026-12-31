<?php

namespace App\Services;

use App\Enums\PocketTransactionType;
use App\Enums\TripStatus;
use App\Models\BankAccount;
use App\Models\Pocket;
use App\Models\PocketTransaction;
use App\Models\Trip;
use App\Models\TripPayment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class FinancialReportService
{
    public function __construct(
        protected BankAccountAccessService $bankAccountAccessService,
        protected PocketAccessService $pocketAccessService,
        protected TripPaymentService $tripPaymentService,
    ) {}

    /**
     * Tab A: Client & Pocket statement strictly filtered by user's permitted bank accounts.
     *
     * @param  array{date_from?: ?string, date_to?: ?string, bank_account_id?: int|string|null, client_id?: int|string|null, vehicle_id?: int|string|null}  $filters
     * @return array{
     *     pockets: Collection<int, Pocket>,
     *     transactions: Collection<int, PocketTransaction>,
     *     totals: array{
     *         current_pockets_balance: string,
     *         total_inflows: string,
     *         total_outflows: string,
     *         net_variation: string,
     *         transactions_count: int,
     *     }
     * }
     */
    public function getClientPocketStatement(?User $user, array $filters = []): array
    {
        $bankAccountId = $this->normalizeId($filters['bank_account_id'] ?? null);
        $clientId = $this->normalizeId($filters['client_id'] ?? null);
        $dateFrom = $this->normalizeDate($filters['date_from'] ?? null);
        $dateTo = $this->normalizeDate($filters['date_to'] ?? null);

        $pockets = $this->pocketAccessService
            ->scopeVisibleForUser(Pocket::query(), $user)
            ->with(['bankAccount', 'client'])
            ->when($bankAccountId, fn (Builder $q): Builder => $q->where('bank_account_id', $bankAccountId))
            ->when($clientId, fn (Builder $q): Builder => $q->where('client_id', $clientId))
            ->orderBy('bank_account_id')
            ->orderBy('name')
            ->get();

        $transactions = $this->pocketAccessService
            ->scopeTransactionsVisibleForUser(PocketTransaction::query(), $user)
            ->with(['bankAccount', 'pocket.client', 'user'])
            ->when($bankAccountId, fn (Builder $q): Builder => $q->where('bank_account_id', $bankAccountId))
            ->when($clientId, fn (Builder $q): Builder => $q->whereHas('pocket', fn (Builder $pq): Builder => $pq->where('client_id', $clientId)))
            ->when($dateFrom, fn (Builder $q): Builder => $q->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo, fn (Builder $q): Builder => $q->whereDate('created_at', '<=', $dateTo))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $currentPocketsBalance = '0.00';
        foreach ($pockets as $pocket) {
            $currentPocketsBalance = bcadd($currentPocketsBalance, (string) $pocket->balance, 2);
        }

        $totalInflows = '0.00';
        $totalOutflows = '0.00';

        foreach ($transactions as $transaction) {
            $amount = bcadd((string) $transaction->amount, '0', 2);

            if ($transaction->type === PocketTransactionType::Adjustment) {
                $delta = bcsub((string) $transaction->balance_after, (string) $transaction->balance_before, 2);
                if (bccomp($delta, '0.00', 2) >= 0) {
                    $totalInflows = bcadd($totalInflows, $amount, 2);
                } else {
                    $totalOutflows = bcadd($totalOutflows, $amount, 2);
                }
            } elseif ($transaction->type->isInflow()) {
                $totalInflows = bcadd($totalInflows, $amount, 2);
            } else {
                $totalOutflows = bcadd($totalOutflows, $amount, 2);
            }
        }

        return [
            'pockets' => $pockets,
            'transactions' => $transactions,
            'totals' => [
                'current_pockets_balance' => $currentPocketsBalance,
                'total_inflows' => $totalInflows,
                'total_outflows' => $totalOutflows,
                'net_variation' => bcsub($totalInflows, $totalOutflows, 2),
                'transactions_count' => $transactions->count(),
            ],
        ];
    }

    /**
     * Tab B: Trips, advances, and pending debt grouped by Vehicle plate.
     *
     * @param  array{date_from?: ?string, date_to?: ?string, bank_account_id?: int|string|null, client_id?: int|string|null, vehicle_id?: int|string|null}  $filters
     * @return array{
     *     by_vehicle: array<int, array{
     *         vehicle_id: int,
     *         plate: string,
     *         driver_name: ?string,
     *         ownership_type: string,
     *         trips_count: int,
     *         total_freight: string,
     *         total_paid: string,
     *         total_balance_due: string,
     *     }>,
     *     trips: Collection<int, Trip>,
     *     payments: Collection<int, TripPayment>,
     *     totals: array{
     *         trips_count: int,
     *         total_freight: string,
     *         total_paid: string,
     *         total_balance_due: string,
     *         payments_in_period_total: string,
     *         payments_in_period_count: int,
     *     }
     * }
     */
    public function getVehicleTripsHistory(?User $user, array $filters = []): array
    {
        $bankAccountId = $this->normalizeId($filters['bank_account_id'] ?? null);
        $clientId = $this->normalizeId($filters['client_id'] ?? null);
        $vehicleId = $this->normalizeId($filters['vehicle_id'] ?? null);
        $dateFrom = $this->normalizeDate($filters['date_from'] ?? null);
        $dateTo = $this->normalizeDate($filters['date_to'] ?? null);

        $trips = Trip::query()
            ->with(['vehicle', 'client'])
            ->when($vehicleId, fn (Builder $q): Builder => $q->where('vehicle_id', $vehicleId))
            ->when($clientId, fn (Builder $q): Builder => $q->where('client_id', $clientId))
            ->when($dateFrom, fn (Builder $q): Builder => $q->whereDate('trip_date', '>=', $dateFrom))
            ->when($dateTo, fn (Builder $q): Builder => $q->whereDate('trip_date', '<=', $dateTo))
            ->orderByDesc('trip_date')
            ->orderByDesc('id')
            ->get();

        $payments = $this->tripPaymentService
            ->scopeVisibleForUser(TripPayment::query(), $user)
            ->with(['trip', 'vehicle', 'bankAccount', 'pocket', 'user'])
            ->when($bankAccountId, fn (Builder $q): Builder => $q->where('bank_account_id', $bankAccountId))
            ->when($vehicleId, fn (Builder $q): Builder => $q->where('vehicle_id', $vehicleId))
            ->when($clientId, fn (Builder $q): Builder => $q->whereHas('trip', fn (Builder $tq): Builder => $tq->where('client_id', $clientId)))
            ->when($dateFrom, fn (Builder $q): Builder => $q->whereDate('payment_date', '>=', $dateFrom))
            ->when($dateTo, fn (Builder $q): Builder => $q->whereDate('payment_date', '<=', $dateTo))
            ->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->get();

        $byVehicle = [];
        $totalFreight = '0.00';
        $totalPaid = '0.00';
        $totalBalanceDue = '0.00';

        foreach ($trips as $trip) {
            if ($trip->status === TripStatus::Cancelado) {
                continue;
            }

            $vId = (int) $trip->vehicle_id;

            if (! isset($byVehicle[$vId])) {
                $byVehicle[$vId] = [
                    'vehicle_id' => $vId,
                    'plate' => $trip->vehicle?->plate ?? '—',
                    'driver_name' => $trip->vehicle?->driver_name,
                    'ownership_type' => $trip->vehicle?->ownership_type?->getLabel() ?? '—',
                    'trips_count' => 0,
                    'total_freight' => '0.00',
                    'total_paid' => '0.00',
                    'total_balance_due' => '0.00',
                ];
            }

            $freight = bcadd((string) $trip->freight_value, '0', 2);
            $paid = bcadd((string) $trip->total_paid, '0', 2);
            $due = bcadd((string) $trip->balance_due, '0', 2);

            $byVehicle[$vId]['trips_count']++;
            $byVehicle[$vId]['total_freight'] = bcadd($byVehicle[$vId]['total_freight'], $freight, 2);
            $byVehicle[$vId]['total_paid'] = bcadd($byVehicle[$vId]['total_paid'], $paid, 2);
            $byVehicle[$vId]['total_balance_due'] = bcadd($byVehicle[$vId]['total_balance_due'], $due, 2);

            $totalFreight = bcadd($totalFreight, $freight, 2);
            $totalPaid = bcadd($totalPaid, $paid, 2);
            $totalBalanceDue = bcadd($totalBalanceDue, $due, 2);
        }

        usort($byVehicle, fn (array $a, array $b): int => bccomp($b['total_balance_due'], $a['total_balance_due'], 2));

        $paymentsInPeriodTotal = '0.00';
        foreach ($payments as $payment) {
            $paymentsInPeriodTotal = bcadd($paymentsInPeriodTotal, (string) $payment->amount, 2);
        }

        return [
            'by_vehicle' => $byVehicle,
            'trips' => $trips,
            'payments' => $payments,
            'totals' => [
                'trips_count' => $trips->where('status', '!=', TripStatus::Cancelado)->count(),
                'total_freight' => $totalFreight,
                'total_paid' => $totalPaid,
                'total_balance_due' => $totalBalanceDue,
                'payments_in_period_total' => $paymentsInPeriodTotal,
                'payments_in_period_count' => $payments->count(),
            ],
        ];
    }

    /**
     * Tab C: Bank account reconciliation (current_balance vs SUM(pockets.balance)) + period flows.
     *
     * @param  array{date_from?: ?string, date_to?: ?string, bank_account_id?: int|string|null, client_id?: int|string|null, vehicle_id?: int|string|null}  $filters
     * @return array{
     *     accounts: array<int, array{
     *         id: int,
     *         code: string,
     *         name: string,
     *         bank_name: string,
     *         account_number: string,
     *         account_type: string,
     *         is_active: bool,
     *         current_balance: string,
     *         pockets_sum: string,
     *         delta: string,
     *         is_discrepant: bool,
     *         period_inflows: string,
     *         period_outflows: string,
     *         period_net: string,
     *         pockets: array<int, array{
     *             id: int,
     *             name: string,
     *             client_name: ?string,
     *             is_company_profit: bool,
     *             is_active: bool,
     *             balance: string,
     *         }>
     *     }>,
     *     totals: array{
     *         total_bank_balance: string,
     *         total_pockets_sum: string,
     *         total_delta: string,
     *         discrepant_accounts_count: int,
     *         total_period_inflows: string,
     *         total_period_outflows: string,
     *     }
     * }
     */
    public function getBankAccountReconciliation(?User $user, array $filters = []): array
    {
        $bankAccountId = $this->normalizeId($filters['bank_account_id'] ?? null);
        $dateFrom = $this->normalizeDate($filters['date_from'] ?? null);
        $dateTo = $this->normalizeDate($filters['date_to'] ?? null);

        $accounts = $this->bankAccountAccessService
            ->scopeVisibleForUser(BankAccount::query(), $user)
            ->when($bankAccountId, fn (Builder $q): Builder => $q->whereKey($bankAccountId))
            ->with([
                'pockets' => fn ($q) => $q
                    ->with('client')
                    ->orderByDesc('is_company_profit')
                    ->orderBy('name'),
            ])
            ->orderBy('code')
            ->get();

        $accountIds = $accounts->pluck('id')->all();

        $transactionsByAccount = empty($accountIds)
            ? collect()
            : PocketTransaction::query()
                ->whereIn('bank_account_id', $accountIds)
                ->when($dateFrom, fn (Builder $q): Builder => $q->whereDate('created_at', '>=', $dateFrom))
                ->when($dateTo, fn (Builder $q): Builder => $q->whereDate('created_at', '<=', $dateTo))
                ->get(['bank_account_id', 'type', 'amount', 'balance_before', 'balance_after'])
                ->groupBy('bank_account_id');

        $rows = [];
        $totalBankBalance = '0.00';
        $totalPocketsSum = '0.00';
        $totalPeriodInflows = '0.00';
        $totalPeriodOutflows = '0.00';
        $discrepantCount = 0;

        foreach ($accounts as $account) {
            $currentBalance = bcadd((string) $account->current_balance, '0', 2);
            $pocketsSum = '0.00';
            $pocketRows = [];

            foreach ($account->pockets as $pocket) {
                $balance = bcadd((string) $pocket->balance, '0', 2);
                $pocketsSum = bcadd($pocketsSum, $balance, 2);

                $pocketRows[] = [
                    'id' => (int) $pocket->getKey(),
                    'name' => $pocket->name,
                    'client_name' => $pocket->client?->name,
                    'is_company_profit' => (bool) $pocket->is_company_profit,
                    'is_active' => (bool) $pocket->is_active,
                    'balance' => $balance,
                ];
            }

            $delta = bcsub($currentBalance, $pocketsSum, 2);
            $isDiscrepant = bccomp($delta, '0.00', 2) !== 0;

            if ($isDiscrepant) {
                $discrepantCount++;
            }

            $periodInflows = '0.00';
            $periodOutflows = '0.00';

            foreach ($transactionsByAccount->get($account->getKey(), collect()) as $tx) {
                $amount = bcadd((string) $tx->amount, '0', 2);

                if ($tx->type === PocketTransactionType::Adjustment) {
                    $adjDelta = bcsub((string) $tx->balance_after, (string) $tx->balance_before, 2);
                    if (bccomp($adjDelta, '0.00', 2) >= 0) {
                        $periodInflows = bcadd($periodInflows, $amount, 2);
                    } else {
                        $periodOutflows = bcadd($periodOutflows, $amount, 2);
                    }
                } elseif ($tx->type->isInflow()) {
                    $periodInflows = bcadd($periodInflows, $amount, 2);
                } else {
                    $periodOutflows = bcadd($periodOutflows, $amount, 2);
                }
            }

            $totalBankBalance = bcadd($totalBankBalance, $currentBalance, 2);
            $totalPocketsSum = bcadd($totalPocketsSum, $pocketsSum, 2);
            $totalPeriodInflows = bcadd($totalPeriodInflows, $periodInflows, 2);
            $totalPeriodOutflows = bcadd($totalPeriodOutflows, $periodOutflows, 2);

            $rows[] = [
                'id' => (int) $account->getKey(),
                'code' => $account->code,
                'name' => $account->name,
                'bank_name' => $account->bank_name,
                'account_number' => $account->account_number,
                'account_type' => $account->account_type?->getLabel() ?? (string) $account->account_type,
                'is_active' => (bool) $account->is_active,
                'current_balance' => $currentBalance,
                'pockets_sum' => $pocketsSum,
                'delta' => $delta,
                'is_discrepant' => $isDiscrepant,
                'period_inflows' => $periodInflows,
                'period_outflows' => $periodOutflows,
                'period_net' => bcsub($periodInflows, $periodOutflows, 2),
                'pockets' => $pocketRows,
            ];
        }

        return [
            'accounts' => $rows,
            'totals' => [
                'total_bank_balance' => $totalBankBalance,
                'total_pockets_sum' => $totalPocketsSum,
                'total_delta' => bcsub($totalBankBalance, $totalPocketsSum, 2),
                'discrepant_accounts_count' => $discrepantCount,
                'total_period_inflows' => $totalPeriodInflows,
                'total_period_outflows' => $totalPeriodOutflows,
            ],
        ];
    }

    protected function normalizeId(mixed $value): ?int
    {
        if ($value === null || $value === '' || ! is_numeric($value)) {
            return null;
        }

        $int = (int) $value;

        return $int > 0 ? $int : null;
    }

    protected function normalizeDate(mixed $value): ?string
    {
        $raw = trim((string) ($value ?? ''));

        return $raw !== '' ? $raw : null;
    }
}
