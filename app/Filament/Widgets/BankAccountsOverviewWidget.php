<?php

namespace App\Filament\Widgets;

use App\Models\User;
use App\Services\DashboardMetricsService;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class BankAccountsOverviewWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 2;

    protected static bool $isLazy = false;

    protected function getColumns(): int
    {
        return 4;
    }

    protected function getStats(): array
    {
        /** @var User|null $user */
        $user = auth()->user();

        $metrics = app(DashboardMetricsService::class)->getMetricsForUser($user);

        $balanceFormatted = '$ ' . number_format((float) $metrics['consolidated_balance'], 2, ',', '.');
        $debtFormatted = '$ ' . number_format((float) $metrics['pending_vehicles_debt'], 2, ',', '.');
        $monthlyPaymentsFormatted = '$ ' . number_format((float) $metrics['monthly_payments_total'], 2, ',', '.');
        $profitFormatted = '$ ' . number_format((float) $metrics['company_profit_balance'], 2, ',', '.');

        $accountSummary = collect($metrics['accounts_breakdown'])
            ->map(fn (array $account): string => sprintf(
                '%s: $ %s',
                $account['code'],
                number_format((float) $account['current_balance'], 0, ',', '.'),
            ))
            ->implode(' · ');

        $hasDebt = bccomp($metrics['pending_vehicles_debt'], '0.00', 2) > 0;

        return [
            Stat::make('Saldo Total Disponible', $balanceFormatted)
                ->description($accountSummary !== '' ? $accountSummary : 'Sin cuentas asignadas')
                ->descriptionIcon('heroicon-m-building-library')
                ->color('primary'),

            Stat::make('Deuda Pendiente a Placas', $debtFormatted)
                ->description(sprintf(
                    '%d viaje(s) abierto(s) · %d placa(s)',
                    $metrics['open_trips_count'],
                    $metrics['vehicles_with_debt_count'],
                ))
                ->descriptionIcon('heroicon-m-truck')
                ->color($hasDebt ? 'danger' : 'success'),

            Stat::make('Pagos del Mes', $monthlyPaymentsFormatted)
                ->description(sprintf(
                    '%d adelanto(s) / liquidación(es) este mes',
                    $metrics['monthly_payments_count'],
                ))
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('info'),

            Stat::make('Utilidades Registradas', $profitFormatted)
                ->description(sprintf(
                    '%d bolsillo(s) de utilidad empresa',
                    $metrics['company_profit_pockets_count'],
                ))
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('success'),
        ];
    }
}
