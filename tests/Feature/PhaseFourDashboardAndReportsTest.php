<?php

namespace Tests\Feature;

use App\Actions\Reports\ExportReportCsvAction;
use App\Enums\TripPaymentType;
use App\Enums\VehicleOwnershipType;
use App\Models\BankAccount;
use App\Models\Client;
use App\Models\Pocket;
use App\Models\Trip;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\DashboardMetricsService;
use App\Services\FinancialReportService;
use App\Services\LedgerService;
use App\Services\TripPaymentService;
use App\Services\TripService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseFourDashboardAndReportsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_dashboard_metrics_respect_user_account_scope_and_reconciliation(): void
    {
        $admin = User::where('email', 'admin@transporteruizpino.com')->firstOrFail();
        $operador = User::where('email', 'operador@transporteruizpino.com')->firstOrFail();
        $consulta = User::where('email', 'consulta@transporteruizpino.com')->firstOrFail();

        $cta1 = BankAccount::where('code', 'CTA1')->firstOrFail();
        $cta2 = BankAccount::where('code', 'CTA2')->firstOrFail();

        $clientA = Client::create(['name' => 'Cliente A']);
        $clientB = Client::create(['name' => 'Cliente B']);

        $pocketA = Pocket::create(['bank_account_id' => $cta1->id, 'client_id' => $clientA->id, 'name' => 'Cliente A']);
        $pocketB = Pocket::create(['bank_account_id' => $cta1->id, 'client_id' => $clientB->id, 'name' => 'Cliente B']);
        $pocketProfit = Pocket::create(['bank_account_id' => $cta2->id, 'name' => 'Utilidad Empresa', 'is_company_profit' => true]);

        $ledger = app(LedgerService::class);
        $ledger->deposit($pocketA, 100000, $admin, 'DEP-A');
        $ledger->deposit($pocketB, 99000, $admin, 'DEP-B');
        $ledger->deposit($pocketProfit, 300000, $admin, 'DEP-UTIL');

        $vehicle = Vehicle::create(['plate' => 'DAS123', 'driver_name' => 'Pedro Gómez', 'ownership_type' => VehicleOwnershipType::Tercero]);
        $trip = Trip::create(app(TripService::class)->prepareNewTripData([
            'vehicle_id' => $vehicle->id,
            'client_id' => $clientA->id,
            'origin' => 'Bogotá',
            'destination' => 'Cali',
            'trip_date' => now()->toDateString(),
            'freight_value' => 250000,
        ], $admin));

        app(TripPaymentService::class)->registerPayment(
            trip: $trip,
            bankAccount: $cta2,
            pocket: $pocketProfit,
            paymentType: TripPaymentType::Adelanto,
            amount: 50000,
            actor: $admin,
            paymentDate: now()->toDateString(),
        );

        $service = app(DashboardMetricsService::class);

        $adminMetrics = $service->getMetricsForUser($admin);
        $this->assertSame('449000.00', $adminMetrics['consolidated_balance']);
        $this->assertSame('200000.00', $adminMetrics['pending_vehicles_debt']);
        $this->assertSame('50000.00', $adminMetrics['monthly_payments_total']);
        $this->assertSame(1, $adminMetrics['monthly_payments_count']);
        $this->assertSame('250000.00', $adminMetrics['company_profit_balance']);
        $this->assertFalse($adminMetrics['has_discrepancies']);
        $this->assertSame(0, $adminMetrics['reconciliation_issues_count']);

        // Operador solo ve CTA1 (Cliente A + Cliente B = 199.000), no CTA2 ni pagos de CTA2
        $operadorMetrics = $service->getMetricsForUser($operador);
        $this->assertSame('199000.00', $operadorMetrics['consolidated_balance']);
        $this->assertSame('0.00', $operadorMetrics['monthly_payments_total']);
        $this->assertSame('0.00', $operadorMetrics['company_profit_balance']);
        $this->assertCount(1, $operadorMetrics['accounts_breakdown']);

        // Consulta solo ve CTA2 (250.000 utilidad)
        $consultaMetrics = $service->getMetricsForUser($consulta);
        $this->assertSame('250000.00', $consultaMetrics['consolidated_balance']);
        $this->assertSame('250000.00', $consultaMetrics['company_profit_balance']);
        $this->assertSame('50000.00', $consultaMetrics['monthly_payments_total']);

        // Simular descuadre manual en BD
        $cta1->update(['current_balance' => 205000.00]);
        $discrepantMetrics = $service->getMetricsForUser($operador);
        $this->assertTrue($discrepantMetrics['has_discrepancies']);
        $this->assertSame(1, $discrepantMetrics['reconciliation_issues_count']);
        $this->assertSame('6000.00', $discrepantMetrics['total_discrepancy_delta']);
    }

    public function test_reports_service_enforces_filters_and_account_isolation(): void
    {
        $admin = User::where('email', 'admin@transporteruizpino.com')->firstOrFail();
        $operador = User::where('email', 'operador@transporteruizpino.com')->firstOrFail();

        $cta1 = BankAccount::where('code', 'CTA1')->firstOrFail();
        $cta2 = BankAccount::where('code', 'CTA2')->firstOrFail();

        $client = Client::create(['name' => 'Cliente Reporte']);
        $pocket1 = Pocket::create(['bank_account_id' => $cta1->id, 'client_id' => $client->id, 'name' => 'Bolsillo CTA1']);
        $pocket2 = Pocket::create(['bank_account_id' => $cta2->id, 'client_id' => $client->id, 'name' => 'Bolsillo CTA2']);

        $ledger = app(LedgerService::class);
        $ledger->deposit($pocket1, 100000, $admin, 'REF-CTA1');
        $ledger->deposit($pocket2, 200000, $admin, 'REF-CTA2');

        $reportService = app(FinancialReportService::class);

        // Operador intenta filtrar explícitamente por CTA2 (no asignada) -> vacío
        $blockedStatement = $reportService->getClientPocketStatement($operador, [
            'bank_account_id' => $cta2->id,
        ]);
        $this->assertCount(0, $blockedStatement['pockets']);
        $this->assertCount(0, $blockedStatement['transactions']);

        // Admin sí ve ambas cuentas en conciliación
        $reconciliation = $reportService->getBankAccountReconciliation($admin);
        $this->assertSame('300000.00', $reconciliation['totals']['total_bank_balance']);
        $this->assertSame('300000.00', $reconciliation['totals']['total_pockets_sum']);
        $this->assertSame(0, $reconciliation['totals']['discrepant_accounts_count']);
    }

    public function test_csv_export_includes_utf8_bom_and_sanitizes_formulas(): void
    {
        $admin = User::where('email', 'admin@transporteruizpino.com')->firstOrFail();
        $cta1 = BankAccount::where('code', 'CTA1')->firstOrFail();
        $client = Client::create(['name' => 'Cliente Export']);
        $pocket = Pocket::create(['bank_account_id' => $cta1->id, 'client_id' => $client->id, 'name' => 'Bolsillo Export']);

        app(LedgerService::class)->deposit($pocket, 100000, $admin, '=SUM(A1:A2)', 'Prueba tilde ó');

        $exporter = app(ExportReportCsvAction::class);

        foreach (['statement', 'vehicles', 'reconciliation'] as $tab) {
            $response = $exporter->execute($tab, $admin, []);

            ob_start();
            $response->sendContent();
            $csv = (string) ob_get_clean();

            $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
            $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));

            if ($tab === 'statement') {
                $this->assertStringContainsString("'=SUM(A1:A2)", $csv);
                $this->assertStringContainsString('Prueba tilde ó', $csv);
            }
        }
    }

    public function test_dashboard_and_reports_page_render_for_admin(): void
    {
        $admin = User::where('email', 'admin@transporteruizpino.com')->firstOrFail();

        $this->assertDashboardAndReportsRender($admin);
    }

    public function test_dashboard_and_reports_page_render_for_operador(): void
    {
        $operador = User::where('email', 'operador@transporteruizpino.com')->firstOrFail();

        $this->assertDashboardAndReportsRender($operador);
    }

    public function test_dashboard_and_reports_page_render_for_consulta(): void
    {
        $consulta = User::where('email', 'consulta@transporteruizpino.com')->firstOrFail();

        $this->assertDashboardAndReportsRender($consulta);
    }

    protected function assertDashboardAndReportsRender(User $user): void
    {
        $this->actingAs($user)
            ->get('http://' . config('app.admin_domain') . '/')
            ->assertOk()
            ->assertSee('Saldo Total Disponible')
            ->assertSee('Deuda Pendiente a Placas')
            ->assertSee('Distribución de Saldos por Cuenta y Bolsillo')
            ->assertSee('Placas con Saldo Pendiente por Pagar')
            ->assertSee('Últimos 10 Movimientos Contables');

        $this->actingAs($user)
            ->get('http://' . config('app.admin_domain') . '/reports')
            ->assertOk()
            ->assertSee('Reportes Financieros y Operativos')
            ->assertSee('Extracto por Cliente y Bolsillo')
            ->assertSee('Viajes, Adelantos y Deuda por Placa')
            ->assertSee('Conciliación de Cuenta Bancaria');
    }
}
