<?php

namespace App\Services;

use App\Enums\BankAccountType;
use App\Models\BankAccount;
use App\Models\User;

class BankAccountDashboardService
{
    public function __construct(
        protected BankAccountAccessService $accessService,
    ) {}

    /**
     * Builds financial summary metrics strictly scoped to the accounts visible by the user.
     *
     * @return array{
     *     total_balance: float,
     *     total_accounts: int,
     *     active_accounts: int,
     *     corriente_count: int,
     *     ahorros_count: int,
     *     banks_count: int
     * }
     */
    public function getSummaryForUser(?User $user): array
    {
        $accounts = $this->accessService
            ->scopeVisibleForUser(BankAccount::query(), $user)
            ->get(['bank_name', 'account_type', 'current_balance', 'is_active']);

        return [
            'total_balance' => (float) $accounts->sum('current_balance'),
            'total_accounts' => $accounts->count(),
            'active_accounts' => $accounts->where('is_active', true)->count(),
            'corriente_count' => $accounts->where('account_type', BankAccountType::Corriente)->count(),
            'ahorros_count' => $accounts->where('account_type', BankAccountType::Ahorros)->count(),
            'banks_count' => $accounts->pluck('bank_name')->filter()->unique()->count(),
        ];
    }
}
