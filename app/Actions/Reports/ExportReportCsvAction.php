<?php

namespace App\Actions\Reports;

use App\Models\User;
use App\Services\FinancialReportService;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportReportCsvAction
{
    public function __construct(
        protected FinancialReportService $reportService,
    ) {}

    /**
     * Streams a UTF-8 BOM CSV file compatible with Microsoft Excel for the active report tab.
     *
     * @param  array{date_from?: ?string, date_to?: ?string, bank_account_id?: int|string|null, client_id?: int|string|null, vehicle_id?: int|string|null}  $filters
     */
    public function execute(string $tab, ?User $user, array $filters = []): StreamedResponse
    {
        $timestamp = now()->format('Ymd_His');

        $filename = match ($tab) {
            'vehicles' => "reporte_placas_viajes_{$timestamp}.csv",
            'reconciliation' => "reporte_conciliacion_cuentas_{$timestamp}.csv",
            default => "reporte_extracto_bolsillos_{$timestamp}.csv",
        };

        return response()->streamDownload(function () use ($tab, $user, $filters): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            // UTF-8 BOM for Microsoft Excel compatibility with Spanish accents
            fwrite($handle, "\xEF\xBB\xBF");

            match ($tab) {
                'vehicles' => $this->writeVehiclesCsv($handle, $user, $filters),
                'reconciliation' => $this->writeReconciliationCsv($handle, $user, $filters),
                default => $this->writeStatementCsv($handle, $user, $filters),
            };

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    /**
     * @param  resource  $handle
     * @param  array<string, mixed>  $filters
     */
    protected function writeStatementCsv($handle, ?User $user, array $filters): void
    {
        $data = $this->reportService->getClientPocketStatement($user, $filters);

        fputcsv($handle, [
            'Fecha',
            'Cuenta',
            'Bolsillo',
            'Cliente / Tipo',
            'Tipo Movimiento',
            'Monto (COP)',
            'Saldo Anterior (COP)',
            'Nuevo Saldo (COP)',
            'Referencia',
            'Descripción',
            'Registrado Por',
        ]);

        foreach ($data['transactions'] as $tx) {
            $owner = $tx->pocket?->client?->name
                ?? ($tx->pocket?->is_company_profit ? 'Utilidad Empresa' : 'Fondo General');

            fputcsv($handle, $this->sanitizeRow([
                $tx->created_at?->format('Y-m-d H:i:s') ?? '',
                $tx->bankAccount?->code ?? '',
                $tx->pocket?->name ?? '',
                $owner,
                $tx->type?->getLabel() ?? (string) $tx->type,
                $tx->amount,
                $tx->balance_before,
                $tx->balance_after,
                $tx->reference ?? '',
                $tx->description ?? '',
                $tx->user?->name ?? '',
            ]));
        }
    }

    /**
     * @param  resource  $handle
     * @param  array<string, mixed>  $filters
     */
    protected function writeVehiclesCsv($handle, ?User $user, array $filters): void
    {
        $data = $this->reportService->getVehicleTripsHistory($user, $filters);

        fputcsv($handle, [
            'Código Viaje',
            'Fecha',
            'Placa',
            'Conductor',
            'Cliente',
            'Origen',
            'Destino',
            'Flete Acordado (COP)',
            'Total Pagado (COP)',
            'Saldo Pendiente (COP)',
            'Estado',
        ]);

        foreach ($data['trips'] as $trip) {
            fputcsv($handle, $this->sanitizeRow([
                $trip->trip_code,
                $trip->trip_date?->format('Y-m-d') ?? '',
                $trip->vehicle?->plate ?? '',
                $trip->vehicle?->driver_name ?? '',
                $trip->client?->name ?? '',
                $trip->origin,
                $trip->destination,
                $trip->freight_value,
                $trip->total_paid,
                $trip->balance_due,
                $trip->status?->getLabel() ?? (string) $trip->status,
            ]));
        }
    }

    /**
     * @param  resource  $handle
     * @param  array<string, mixed>  $filters
     */
    protected function writeReconciliationCsv($handle, ?User $user, array $filters): void
    {
        $data = $this->reportService->getBankAccountReconciliation($user, $filters);

        fputcsv($handle, [
            'Código Cuenta',
            'Nombre Cuenta',
            'Banco',
            'Número de Cuenta',
            'Saldo Cuenta (COP)',
            'Suma Bolsillos (COP)',
            'Diferencia / Delta (COP)',
            'Estado Conciliación',
            'Entradas Período (COP)',
            'Salidas Período (COP)',
        ]);

        foreach ($data['accounts'] as $account) {
            fputcsv($handle, $this->sanitizeRow([
                $account['code'],
                $account['name'],
                $account['bank_name'],
                $account['account_number'],
                $account['current_balance'],
                $account['pockets_sum'],
                $account['delta'],
                $account['is_discrepant'] ? 'DESCUADRE' : 'CONCILIADA',
                $account['period_inflows'],
                $account['period_outflows'],
            ]));
        }
    }

    /**
     * Prevents CSV formula injection when opening exports in Excel.
     *
     * @param  array<int, mixed>  $row
     * @return array<int, string>
     */
    protected function sanitizeRow(array $row): array
    {
        return array_map(function (mixed $cell): string {
            $value = (string) ($cell ?? '');

            if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true) && ! is_numeric($value)) {
                return "'" . $value;
            }

            return $value;
        }, $row);
    }
}
