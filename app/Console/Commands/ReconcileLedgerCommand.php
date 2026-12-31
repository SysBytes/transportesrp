<?php

namespace App\Console\Commands;

use App\Services\LedgerReconciliationService;
use Illuminate\Console\Command;

class ReconcileLedgerCommand extends Command
{
    protected $signature = 'ledger:reconcile
        {--account= : Auditar solo una cuenta por código (ej. CTA1)}
        {--fix-report : Mostrar diagnóstico detallado por bolsillo y guía de remediación contable}';

    protected $description = 'Audita la conciliación entre bank_accounts.current_balance, SUM(pockets.balance) y pocket_transactions.';

    public function handle(LedgerReconciliationService $reconciliationService): int
    {
        $accountOption = $this->option('account');
        $showFixReport = (bool) $this->option('fix-report');

        $report = $reconciliationService->audit(is_string($accountOption) ? $accountOption : null);

        if (! $report['account_found']) {
            $this->error("No se encontró ninguna cuenta bancaria con el código \"{$accountOption}\".");

            return self::FAILURE;
        }

        if (empty($report['accounts'])) {
            $this->info('No hay cuentas bancarias registradas para auditar.');

            return self::SUCCESS;
        }

        $rows = array_map(fn (array $row): array => [
            $row['code'],
            $row['name'],
            '$ ' . number_format((float) $row['account_balance'], 2, ',', '.'),
            '$ ' . number_format((float) $row['pockets_sum'], 2, ',', '.'),
            '$ ' . number_format((float) $row['ledger_sum'], 2, ',', '.'),
            '$ ' . number_format((float) $row['delta_account_vs_pockets'], 2, ',', '.'),
            '$ ' . number_format((float) $row['delta_pockets_vs_ledger'], 2, ',', '.'),
            $row['is_ok'] ? 'OK' : 'DESCUADRE',
        ], $report['accounts']);

        $this->table(
            ['Código', 'Cuenta', 'Saldo Cuenta', 'Suma Bolsillos', 'Saldo Ledger', 'Δ Cta/Bols', 'Δ Bols/Ledg', 'Estado'],
            $rows,
        );

        if ($showFixReport || ! empty($report['discrepant_pockets'])) {
            if (empty($report['discrepant_pockets'])) {
                $this->info('Diagnóstico por bolsillo: no se encontraron discrepancias ni cadenas rotas.');
            } else {
                $this->newLine();
                $this->warn('Bolsillos con discrepancias detectadas:');

                $pocketRows = array_map(fn (array $p): array => [
                    $p['account_code'],
                    $p['pocket_id'],
                    $p['pocket_name'],
                    '$ ' . number_format((float) $p['pocket_balance'], 2, ',', '.'),
                    '$ ' . number_format((float) $p['ledger_balance'], 2, ',', '.'),
                    '$ ' . number_format((float) $p['delta'], 2, ',', '.'),
                    $p['chain_valid'] ? 'OK' : 'ROTA (tx #' . $p['broken_transaction_id'] . ')',
                ], $report['discrepant_pockets']);

                $this->table(
                    ['Cuenta', 'ID', 'Bolsillo', 'Saldo Bolsillo', 'Saldo Ledger', 'Delta', 'Cadena'],
                    $pocketRows,
                );
            }
        }

        if ($report['is_healthy']) {
            $this->info('Conciliación exitosa: todas las cuentas, bolsillos y movimientos cuadran exactamente.');

            return self::SUCCESS;
        }

        $this->error('ALERTA: se detectaron descuadres contables.');
        $this->line('Recomendación: revisa modificaciones manuales en BD o registra/corrige los movimientos mediante LedgerService antes de operar.');

        return self::FAILURE;
    }
}
