<?php

namespace App\Services;

use App\Enums\TripStatus;
use App\Models\BankAccount;
use App\Models\Pocket;
use App\Models\PocketTransaction;
use App\Models\Trip;
use App\Models\TripPayment;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

class DashboardMetricsService
{
    public function __construct(
        protected BankAccountAccessService $bankAccountAccessService,
        protected PocketAccessService $pocketAccessService,
        protected TripPaymentService $tripPaymentService,
    ) {}

    /**
     * Computes consolidated dashboard metrics and bank-account reconciliation strictly scoped to the user's permitted accounts.
     *
     * @return array{
     *     consolidated_balance: string,
     *     accounts_count: int,
     *     active_accounts_count: int,
     *     accounts_breakdown: array<int, array{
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
     *         pockets: array<int, array{
     *             id: int,
     *             name: string,
     *             client_name: ?string,
     *             is_company_profit: bool,
     *             is_active: bool,
     *             balance: string,
     *         }>
     *     }>,
     *     pending_vehicles_debt: string,
     *     open_trips_count: int,
     *     vehicles_with_debt_count: int,
     *     monthly_payments_total: string,
     *     monthly_payments_count: int,
     *     company_profit_balance: string,
     *     company_profit_pockets_count: int,
     *     reconciliation_issues_count: int,
     *     has_discrepancies: bool,
     *     total_discrepancy_delta: string,
     * }
     */
    public function getMetricsForUser(?User $user, ?CarbonInterface $month = null): array
    {
        $referenceDate = $month ?? now();
        $monthStart = $referenceDate->copy()->startOfMonth()->toDateString();
        $monthEnd = $referenceDate->copy()->endOfMonth()->toDateString();

        $accounts = $this->bankAccountAccessService
            ->scopeVisibleForUser(BankAccount::query(), $user)
            ->with([
                'pockets' => fn ($query) => $query
                    ->with('client')
                    ->orderByDesc('is_company_profit')
                    ->orderBy('name'),
            ])
            ->orderBy('code')
            ->get();

        $consolidatedBalance = '0.00';
        $companyProfitBalance = '0.00';
        $companyProfitPocketsCount = 0;
        $reconciliationIssuesCount = 0;
        $totalDiscrepancyDelta = '0.00';
        $accountsBreakdown = [];

        foreach ($accounts as $account) {
            $accountBalance = bcadd((string) $account->current_balance, '0', 2);
            $consolidatedBalance = bcadd($consolidatedBalance, $accountBalance, 2);

            $pocketsSum = '0.00';
            $pocketRows = [];

            foreach ($account->pockets as $pocket) {
                $pocketBalance = bcadd((string) $pocket->balance, '0', 2);
                $pocketsSum = bcadd($pocketsSum, $pocketBalance, 2);

                if ($pocket->is_company_profit) {
                    $companyProfitBalance = bcadd($companyProfitBalance, $pocketBalance, 2);
                    $companyProfitPocketsCount++;
                }

                $pocketRows[] = [
                    'id' => (int) $pocket->getKey(),
                    'name' => $pocket->name,
                    'client_name' => $pocket->client?->name,
                    'is_company_profit' => (bool) $pocket->is_company_profit,
                    'is_active' => (bool) $pocket->is_active,
                    'balance' => $pocketBalance,
                ];
            }

            $delta = bcsub($accountBalance, $pocketsSum, 2);
            $isDiscrepant = bccomp($delta, '0.00', 2) !== 0;

            if ($isDiscrepant) {
                $reconciliationIssuesCount++;
                $totalDiscrepancyDelta = bcadd($totalDiscrepancyDelta, ltrim($delta, '-'), 2);
            }

            $accountsBreakdown[] = [
                'id' => (int) $account->getKey(),
                'code' => $account->code,
                'name' => $account->name,
                'bank_name' => $account->bank_name,
                'account_number' => $account->account_number,
                'account_type' => $account->account_type?->getLabel() ?? (string) $account->account_type,
                'is_active' => (bool) $account->is_active,
                'current_balance' => $accountBalance,
                'pockets_sum' => $pocketsSum,
                'delta' => $delta,
                'is_discrepant' => $isDiscrepant,
                'pockets' => $pocketRows,
            ];
        }

        $openTripsQuery = Trip::query()
            ->where('status', '!=', TripStatus::Cancelado->value)
            ->where('balance_due', '>', 0);

        $pendingVehiclesDebt = bcadd((string) (clone $openTripsQuery)->sum('balance_due'), '0', 2);
        $openTripsCount = (clone $openTripsQuery)->count();
        $vehiclesWithDebtCount = (clone $openTripsQuery)->distinct('vehicle_id')->count('vehicle_id');

        $monthlyPaymentsQuery = $this->tripPaymentService
            ->scopeVisibleForUser(TripPayment::query(), $user)
            ->whereBetween('payment_date', [$monthStart, $monthEnd]);

        $monthlyPaymentsTotal = bcadd((string) (clone $monthlyPaymentsQuery)->sum('amount'), '0', 2);
        $monthlyPaymentsCount = (clone $monthlyPaymentsQuery)->count();

        return [
            'consolidated_balance' => $consolidatedBalance,
            'accounts_count' => $accounts->count(),
            'active_accounts_count' => $accounts->where('is_active', true)->count(),
            'accounts_breakdown' => $accountsBreakdown,
            'pending_vehicles_debt' => $pendingVehiclesDebt,
            'open_trips_count' => $openTripsCount,
            'vehicles_with_debt_count' => $vehiclesWithDebtCount,
            'monthly_payments_total' => $monthlyPaymentsTotal,
            'monthly_payments_count' => $monthlyPaymentsCount,
            'company_profit_balance' => $companyProfitBalance,
            'company_profit_pockets_count' => $companyProfitPocketsCount,
            'reconciliation_issues_count' => $reconciliationIssuesCount,
            'has_discrepancies' => $reconciliationIssuesCount > 0,
            'total_discrepancy_delta' => $totalDiscrepancyDelta,
        ];
    }

    /**
     * Vehicles with pending unpaid balance across non-cancelled trips.
     *
     * @return Builder<Vehicle>
     */
    public function getPendingVehiclesDebtQuery(): Builder
    {
        return Vehicle::query()
            ->whereHas('trips', function (Builder $query): void {
                $query
                    ->where('status', '!=', TripStatus::Cancelado->value)
                    ->where('balance_due', '>', 0);
            })
            ->withCount([
                'trips as open_trips_count' => fn (Builder $query): Builder => $query
                    ->where('status', '!=', TripStatus::Cancelado->value)
                    ->where('balance_due', '>', 0),
            ])
            ->withSum(
                ['trips as pending_balance_due' => fn (Builder $query): Builder => $query
                    ->where('status', '!=', TripStatus::Cancelado->value)
                    ->where('balance_due', '>', 0)],
                'balance_due',
            )
            ->withSum(
                ['trips as total_paid_sum' => fn (Builder $query): Builder => $query
                    ->where('status', '!=', TripStatus::Cancelado->value)],
                'total_paid',
            )
            ->orderByDesc('pending_balance_due');
    }

    /**
     * Last N pocket transactions restricted to the user's permitted bank accounts.
     *
     * @return Builder<PocketTransaction>
     */
    public function getRecentMovementsQuery(?User $user, int $limit = 10): Builder
    {
        return $this->pocketAccessService
            ->scopeTransactionsVisibleForUser(PocketTransaction::query(), $user)
            ->with(['bankAccount', 'pocket', 'user'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limit);
    }

    /**
     * Pockets visible to the user, ordered by bank account and pocket name.
     *
     * @return Builder<Pocket>
     */
    public function getVisiblePocketsQuery(?User $user): Builder
    {
        return $this->pocketAccessService
            ->scopeVisibleForUser(Pocket::query(), $user)
            ->with(['bankAccount', 'client']);
    }
}
