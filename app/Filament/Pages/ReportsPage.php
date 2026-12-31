<?php

namespace App\Filament\Pages;

use App\Actions\Reports\ExportReportCsvAction;
use App\Models\BankAccount;
use App\Models\Client;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\BankAccountAccessService;
use App\Services\FinancialReportService;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportsPage extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-chart-bar-square';

    protected static ?string $navigationGroup = 'Finanzas';

    protected static ?string $navigationLabel = 'Reportes';

    protected static ?string $title = 'Reportes Financieros y Operativos';

    protected static ?string $slug = 'reports';

    protected static ?int $navigationSort = 5;

    protected static string $view = 'filament.pages.reports-page';

    public string $activeTab = 'statement';

    public ?string $dateFrom = null;

    public ?string $dateTo = null;

    public ?string $bankAccountId = null;

    public ?string $clientId = null;

    public ?string $vehicleId = null;

    public function mount(): void
    {
        $this->dateFrom = now()->startOfMonth()->toDateString();
        $this->dateTo = now()->toDateString();
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['statement', 'vehicles', 'reconciliation'], true)) {
            $this->activeTab = $tab;
        }
    }

    public function resetFilters(): void
    {
        $this->dateFrom = now()->startOfMonth()->toDateString();
        $this->dateTo = now()->toDateString();
        $this->bankAccountId = null;
        $this->clientId = null;
        $this->vehicleId = null;
    }

    public function exportCsv(): StreamedResponse
    {
        /** @var User|null $user */
        $user = auth()->user();

        return app(ExportReportCsvAction::class)->execute(
            tab: $this->activeTab,
            user: $user,
            filters: $this->getFilters(),
        );
    }

    /**
     * @return array{date_from: ?string, date_to: ?string, bank_account_id: ?string, client_id: ?string, vehicle_id: ?string}
     */
    public function getFilters(): array
    {
        return [
            'date_from' => $this->dateFrom ?: null,
            'date_to' => $this->dateTo ?: null,
            'bank_account_id' => $this->bankAccountId ?: null,
            'client_id' => $this->clientId ?: null,
            'vehicle_id' => $this->vehicleId ?: null,
        ];
    }

    /**
     * @return array<int, string>
     */
    public function getBankAccountOptions(): array
    {
        /** @var User|null $user */
        $user = auth()->user();

        return app(BankAccountAccessService::class)
            ->scopeVisibleForUser(BankAccount::query(), $user)
            ->orderBy('code')
            ->get()
            ->mapWithKeys(fn (BankAccount $account): array => [
                $account->getKey() => "{$account->code} — {$account->name}",
            ])
            ->all();
    }

    /**
     * @return array<int, string>
     */
    public function getClientOptions(): array
    {
        return Client::query()
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * @return array<int, string>
     */
    public function getVehicleOptions(): array
    {
        return Vehicle::query()
            ->orderBy('plate')
            ->pluck('plate', 'id')
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function getStatementReport(): array
    {
        /** @var User|null $user */
        $user = auth()->user();

        return app(FinancialReportService::class)->getClientPocketStatement($user, $this->getFilters());
    }

    /**
     * @return array<string, mixed>
     */
    public function getVehiclesReport(): array
    {
        /** @var User|null $user */
        $user = auth()->user();

        return app(FinancialReportService::class)->getVehicleTripsHistory($user, $this->getFilters());
    }

    /**
     * @return array<string, mixed>
     */
    public function getReconciliationReport(): array
    {
        /** @var User|null $user */
        $user = auth()->user();

        return app(FinancialReportService::class)->getBankAccountReconciliation($user, $this->getFilters());
    }

    public function getActiveTabTitle(): string
    {
        return match ($this->activeTab) {
            'vehicles' => 'Historial de Viajes, Adelantos y Deuda por Placa',
            'reconciliation' => 'Conciliación de Cuentas Bancarias',
            default => 'Extracto por Cliente y Bolsillo',
        };
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export_csv')
                ->label('Exportar CSV (Excel)')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->action('exportCsv'),
            Action::make('print_report')
                ->label('Imprimir / PDF')
                ->icon('heroicon-o-printer')
                ->color('gray')
                ->extraAttributes([
                    'onclick' => 'window.print(); return false;',
                ]),
        ];
    }
}
