<?php

namespace Tests\Feature;

use App\Enums\ContactInquiryStatus;
use App\Enums\TripPaymentType;
use App\Enums\VehicleOwnershipType;
use App\Exceptions\InvalidLedgerOperationException;
use App\Models\BankAccount;
use App\Models\Client;
use App\Models\ContactInquiry;
use App\Models\Pocket;
use App\Models\PocketTransaction;
use App\Models\Trip;
use App\Models\TripPayment;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\LedgerService;
use App\Services\PocketService;
use App\Services\TripPaymentService;
use App\Services\TripService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseSixSecurityAndAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_operator_cannot_tamper_pocket_bank_account_or_balance(): void
    {
        $operador = User::where('email', 'operador@transporteruizpino.com')->firstOrFail();
        $cta1 = BankAccount::where('code', 'CTA1')->firstOrFail();
        $cta2 = BankAccount::where('code', 'CTA2')->firstOrFail();

        $pocketService = app(PocketService::class);

        // Operador asignado solo a CTA1 no puede crear bolsillo en CTA2
        try {
            $pocketService->prepareForCreate([
                'bank_account_id' => $cta2->id,
                'name' => 'Bolsillo Manipulado',
                'balance' => '999999.00',
            ], $operador);
            $this->fail('Se esperaba InvalidLedgerOperationException.');
        } catch (InvalidLedgerOperationException) {
            $this->assertDatabaseMissing('pockets', ['name' => 'Bolsillo Manipulado']);
        }

        // Creación legítima en CTA1 siempre fuerza balance inicial = 0.00
        $prepared = $pocketService->prepareForCreate([
            'bank_account_id' => $cta1->id,
            'name' => 'Bolsillo Legítimo',
            'balance' => '500000.00',
        ], $operador);
        $this->assertSame('0.00', $prepared['balance']);

        $pocket = Pocket::create($prepared);

        // En edición, no puede cambiar bank_account_id ni manipular balance
        $updated = $pocketService->prepareForUpdate($pocket, [
            'bank_account_id' => $cta2->id,
            'name' => 'Bolsillo Editado',
            'balance' => '123456.00',
        ], $operador);
        $this->assertSame($cta1->id, $updated['bank_account_id']);
        $this->assertArrayNotHasKey('balance', $updated);
    }

    public function test_consulta_role_is_strictly_read_only_across_panel(): void
    {
        $admin = User::where('email', 'admin@transporteruizpino.com')->firstOrFail();
        $consulta = User::where('email', 'consulta@transporteruizpino.com')->firstOrFail();
        $cta2 = BankAccount::where('code', 'CTA2')->firstOrFail();

        $client = Client::create(['name' => 'Cliente Audit']);
        $pocket = Pocket::create(['bank_account_id' => $cta2->id, 'client_id' => $client->id, 'name' => 'Bolsillo CTA2']);
        $tx = app(LedgerService::class)->deposit($pocket, 100000, $admin);
        $vehicle = Vehicle::create(['plate' => 'AUD001', 'ownership_type' => VehicleOwnershipType::Tercero]);
        $trip = Trip::create(app(TripService::class)->prepareNewTripData([
            'vehicle_id' => $vehicle->id,
            'client_id' => $client->id,
            'origin' => 'Bogotá',
            'destination' => 'Cali',
            'trip_date' => now()->toDateString(),
            'freight_value' => 100000,
        ], $admin));
        $payment = app(TripPaymentService::class)->registerPayment(
            $trip,
            $cta2,
            $pocket,
            TripPaymentType::Adelanto,
            50000,
            $admin,
        );
        $inquiry = ContactInquiry::create([
            'full_name' => 'Prospecto Web',
            'phone' => '3001234567',
            'email' => 'prospecto@empresa.com',
            'message' => 'Cotización de carga Bogotá - Cali.',
            'status' => ContactInquiryStatus::Nuevo,
        ]);

        // Policies de solo lectura para consulta
        foreach ([BankAccount::class, Pocket::class, Client::class, Vehicle::class, Trip::class, TripPayment::class, PocketTransaction::class, ContactInquiry::class, User::class] as $modelClass) {
            $this->assertFalse($consulta->can('create', $modelClass), "consulta no debería poder crear {$modelClass}");
        }

        foreach ([$cta2, $pocket, $client, $vehicle, $trip, $payment, $tx, $inquiry, $admin] as $record) {
            $this->assertFalse($consulta->can('update', $record));
            $this->assertFalse($consulta->can('delete', $record));
        }

        // Rutas de creación / edición bloqueadas con 403
        $this->actingAs($consulta)->get('http://' . config('app.admin_domain') . '/bank-accounts/create')->assertForbidden();
        $this->actingAs($consulta)->get('http://' . config('app.admin_domain') . '/pockets/create')->assertForbidden();
        $this->actingAs($consulta)->get('http://' . config('app.admin_domain') . '/clients/create')->assertForbidden();
        $this->actingAs($consulta)->get('http://' . config('app.admin_domain') . '/vehicles/create')->assertForbidden();
        $this->actingAs($consulta)->get('http://' . config('app.admin_domain') . '/trips/create')->assertForbidden();
        $this->actingAs($consulta)->get('http://' . config('app.admin_domain') . '/contact-inquiries/' . $inquiry->id . '/edit')->assertForbidden();

        // Listados permitidos devuelven 200
        $this->actingAs($consulta)->get('http://' . config('app.admin_domain') . '/bank-accounts')->assertOk();
        $this->actingAs($consulta)->get('http://' . config('app.admin_domain') . '/pockets')->assertOk();
    }

    public function test_security_headers_are_present_on_public_and_admin_domains(): void
    {
        $publicResponse = $this->get('http://' . config('app.domain') . '/');
        $publicResponse->assertOk();
        $publicResponse->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $publicResponse->assertHeader('X-Content-Type-Options', 'nosniff');
        $publicResponse->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        $adminResponse = $this->get('http://' . config('app.admin_domain') . '/login');
        $adminResponse->assertOk();
        $adminResponse->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $adminResponse->assertHeader('X-Content-Type-Options', 'nosniff');
        $adminResponse->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_ledger_reconcile_command_passes_when_healthy_and_fails_on_discrepancy(): void
    {
        $admin = User::where('email', 'admin@transporteruizpino.com')->firstOrFail();
        $cta1 = BankAccount::where('code', 'CTA1')->firstOrFail();

        $clientA = Client::create(['name' => 'Cliente A']);
        $clientB = Client::create(['name' => 'Cliente B']);

        $pocketA = Pocket::create(['bank_account_id' => $cta1->id, 'client_id' => $clientA->id, 'name' => 'Cliente A']);
        $pocketB = Pocket::create(['bank_account_id' => $cta1->id, 'client_id' => $clientB->id, 'name' => 'Cliente B']);

        $ledger = app(LedgerService::class);
        $ledger->deposit($pocketA, 100000, $admin);
        $ledger->deposit($pocketB, 99000, $admin);

        // Escenario sano (199.000 == 100.000 + 99.000)
        $this->artisan('ledger:reconcile')
            ->expectsOutputToContain('OK')
            ->expectsOutputToContain('Conciliación exitosa')
            ->assertExitCode(0);

        // Descuadre en cuenta bancaria
        $cta1->update(['current_balance' => 250000.00]);
        $this->artisan('ledger:reconcile', ['--account' => 'CTA1', '--fix-report' => true])
            ->expectsOutputToContain('DESCUADRE')
            ->assertExitCode(1);

        // Restaurar cuenta y descuadrar saldo de bolsillo
        $cta1->update(['current_balance' => 199000.00]);
        $pocketA->update(['balance' => 120000.00]);
        $this->artisan('ledger:reconcile', ['--fix-report' => true])
            ->expectsOutputToContain('DESCUADRE')
            ->assertExitCode(1);

        // Código de cuenta inexistente
        $this->artisan('ledger:reconcile', ['--account' => 'NOEXISTE'])
            ->assertExitCode(1);
    }
}
