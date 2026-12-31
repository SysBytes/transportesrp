<?php

namespace Tests\Feature;

use App\Enums\PocketTransactionType;
use App\Enums\TripPaymentType;
use App\Enums\TripStatus;
use App\Enums\VehicleOwnershipType;
use App\Exceptions\ImmutableLedgerException;
use App\Exceptions\InsufficientPocketBalanceException;
use App\Exceptions\InvalidTripOperationException;
use App\Filament\Resources\TripPaymentResource;
use App\Filament\Resources\VehicleResource;
use App\Models\BankAccount;
use App\Models\Client;
use App\Models\Pocket;
use App\Models\PocketTransaction;
use App\Models\Trip;
use App\Models\TripPayment;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\LedgerService;
use App\Services\TripPaymentService;
use App\Services\TripService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseThreeTripsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_vehicle_normalizes_plate_and_aggregates_trip_financials(): void
    {
        $admin = User::where('email', 'admin@transporteruizpino.com')->firstOrFail();
        $cta1 = BankAccount::where('code', 'CTA1')->firstOrFail();
        $client = Client::create(['name' => 'Industria Colombiana SAS']);
        $pocket = Pocket::create(['bank_account_id' => $cta1->id, 'client_id' => $client->id, 'name' => 'Bolsillo Cliente']);

        app(LedgerService::class)->deposit($pocket, 2000000, $admin, 'DEP-01');

        $vehicle = Vehicle::create([
            'plate' => 'abc123',
            'brand' => 'Kenworth',
            'model' => 'T800',
            'driver_name' => 'Carlos Pérez',
            'ownership_type' => VehicleOwnershipType::Tercero,
        ]);

        $this->assertSame('ABC123', $vehicle->plate);

        $tripService = app(TripService::class);
        $trip1 = Trip::create($tripService->prepareNewTripData([
            'vehicle_id' => $vehicle->id,
            'client_id' => $client->id,
            'origin' => 'Bogotá',
            'destination' => 'Medellín',
            'trip_date' => now()->toDateString(),
            'freight_value' => 1000000,
        ], $admin));

        $trip2 = Trip::create($tripService->prepareNewTripData([
            'vehicle_id' => $vehicle->id,
            'client_id' => $client->id,
            'origin' => 'Medellín',
            'destination' => 'Cali',
            'trip_date' => now()->toDateString(),
            'freight_value' => 800000,
            'status' => TripStatus::Cancelado->value,
        ], $admin));

        $this->assertSame('VJ-0001', $trip1->trip_code);
        $this->assertSame('VJ-0002', $trip2->trip_code);
        $this->assertSame('1000000.00', $trip1->balance_due);
        $this->assertSame('0.00', $trip2->balance_due);

        app(TripPaymentService::class)->registerPayment(
            trip: $trip1,
            bankAccount: $cta1,
            pocket: $pocket,
            paymentType: TripPaymentType::Adelanto,
            amount: 300000,
            actor: $admin,
            reference: 'ANT-01',
        );

        $this->actingAs($admin);
        $row = VehicleResource::getEloquentQuery()->whereKey($vehicle->id)->firstOrFail();

        $this->assertSame(2, (int) $row->trips_count);
        $this->assertSame('300000.00', number_format((float) $row->total_paid_sum, 2, '.', ''));
        $this->assertSame('700000.00', number_format((float) $row->balance_due_sum, 2, '.', ''));
    }

    public function test_advance_and_final_settlement_update_trip_and_ledger(): void
    {
        $admin = User::where('email', 'admin@transporteruizpino.com')->firstOrFail();
        $cta1 = BankAccount::where('code', 'CTA1')->firstOrFail();
        $client = Client::create(['name' => 'Cliente Norte']);
        $pocket = Pocket::create(['bank_account_id' => $cta1->id, 'client_id' => $client->id, 'name' => 'Cliente Norte']);

        app(LedgerService::class)->deposit($pocket, 1000000, $admin, 'DEP-INITIAL');

        $vehicle = Vehicle::create(['plate' => 'xyz987', 'ownership_type' => VehicleOwnershipType::Propio]);
        $trip = Trip::create(app(TripService::class)->prepareNewTripData([
            'vehicle_id' => $vehicle->id,
            'client_id' => $client->id,
            'origin' => 'Cali',
            'destination' => 'Barranquilla',
            'trip_date' => now()->toDateString(),
            'freight_value' => 800000,
        ], $admin));

        $service = app(TripPaymentService::class);

        $advance = $service->registerPayment(
            trip: $trip,
            bankAccount: $cta1,
            pocket: $pocket,
            paymentType: TripPaymentType::Adelanto,
            amount: 300000,
            actor: $admin,
            reference: 'ADV-1',
        );

        $trip->refresh();
        $this->assertSame('300000.00', $trip->total_paid);
        $this->assertSame('500000.00', $trip->balance_due);
        $this->assertSame(TripStatus::ConAdelanto, $trip->status);
        $this->assertSame('700000.00', $pocket->fresh()->balance);
        $this->assertSame('700000.00', $cta1->fresh()->current_balance);
        $this->assertSame(PocketTransactionType::TripAdvance, $advance->pocketTransaction->type);
        $this->assertSame($trip->id, $advance->pocketTransaction->trip_id);

        $finalPayment = $service->registerPayment(
            trip: $trip,
            bankAccount: $cta1,
            pocket: $pocket,
            paymentType: TripPaymentType::LiquidacionFinal,
            amount: 500000,
            actor: $admin,
            reference: 'LIQ-1',
        );

        $trip->refresh();
        $this->assertSame('800000.00', $trip->total_paid);
        $this->assertSame('0.00', $trip->balance_due);
        $this->assertSame(TripStatus::Liquidado, $trip->status);
        $this->assertSame('200000.00', $pocket->fresh()->balance);
        $this->assertSame('200000.00', $cta1->fresh()->current_balance);
        $this->assertSame(PocketTransactionType::TripPayment, $finalPayment->pocketTransaction->type);
    }

    public function test_payment_validation_prevents_overpayment_insufficient_balance_and_unauthorized_accounts(): void
    {
        $admin = User::where('email', 'admin@transporteruizpino.com')->firstOrFail();
        $operador = User::where('email', 'operador@transporteruizpino.com')->firstOrFail();
        $consulta = User::where('email', 'consulta@transporteruizpino.com')->firstOrFail();

        $cta1 = BankAccount::where('code', 'CTA1')->firstOrFail();
        $cta2 = BankAccount::where('code', 'CTA2')->firstOrFail();
        $client = Client::create(['name' => 'Cliente Reglas']);

        $pocket1 = Pocket::create(['bank_account_id' => $cta1->id, 'client_id' => $client->id, 'name' => 'Bolsillo CTA1']);
        $pocket2 = Pocket::create(['bank_account_id' => $cta2->id, 'client_id' => $client->id, 'name' => 'Bolsillo CTA2']);

        $ledger = app(LedgerService::class);
        $ledger->deposit($pocket1, 100000, $admin);
        $ledger->deposit($pocket2, 500000, $admin);

        $vehicle = Vehicle::create(['plate' => 'TRK001', 'ownership_type' => VehicleOwnershipType::Tercero]);
        $trip = Trip::create(app(TripService::class)->prepareNewTripData([
            'vehicle_id' => $vehicle->id,
            'client_id' => $client->id,
            'origin' => 'Bogotá',
            'destination' => 'Bucaramanga',
            'trip_date' => now()->toDateString(),
            'freight_value' => 200000,
        ], $admin));

        $service = app(TripPaymentService::class);

        // 1. Bolsillo sin saldo suficiente (150k > 100k)
        try {
            $service->registerPayment($trip, $cta1, $pocket1, TripPaymentType::Adelanto, 150000, $operador);
            $this->fail('Se esperaba InsufficientPocketBalanceException.');
        } catch (InsufficientPocketBalanceException) {
            $this->assertSame('0.00', $trip->fresh()->total_paid);
        }

        // 2. Sobrepago (> balance_due)
        try {
            $service->registerPayment($trip, $cta2, $pocket2, TripPaymentType::AbonoParcial, 250000, $admin);
            $this->fail('Se esperaba InvalidTripOperationException por sobrepago.');
        } catch (InvalidTripOperationException) {
            $this->assertSame('0.00', $trip->fresh()->total_paid);
        }

        // 3. Bolsillo no pertenece a la cuenta bancaria seleccionada
        try {
            $service->registerPayment($trip, $cta1, $pocket2, TripPaymentType::Adelanto, 50000, $admin);
            $this->fail('Se esperaba InvalidTripOperationException por bolsillo de otra cuenta.');
        } catch (InvalidTripOperationException) {
            $this->assertSame('0.00', $trip->fresh()->total_paid);
        }

        // 4. Operador sin acceso a CTA2
        try {
            $service->registerPayment($trip, $cta2, $pocket2, TripPaymentType::Adelanto, 50000, $operador);
            $this->fail('Se esperaba InvalidTripOperationException por falta de permisos sobre CTA2.');
        } catch (InvalidTripOperationException) {
            $this->assertSame('0.00', $trip->fresh()->total_paid);
        }

        // 5. Rol consulta no puede operar pagos
        try {
            $service->registerPayment($trip, $cta2, $pocket2, TripPaymentType::Adelanto, 50000, $consulta);
            $this->fail('Se esperaba InvalidTripOperationException para rol consulta.');
        } catch (InvalidTripOperationException) {
            $this->assertSame('0.00', $trip->fresh()->total_paid);
        }

        $this->assertSame(0, TripPayment::count());
        $this->assertSame(2, PocketTransaction::count());

        // 6. Viaje liquidado rechaza pagos adicionales
        $service->registerPayment($trip, $cta2, $pocket2, TripPaymentType::LiquidacionFinal, 200000, $admin);
        try {
            $service->registerPayment($trip, $cta2, $pocket2, TripPaymentType::Adelanto, 1000, $admin);
            $this->fail('Se esperaba InvalidTripOperationException para viaje liquidado.');
        } catch (InvalidTripOperationException) {
            $this->assertSame(TripStatus::Liquidado, $trip->fresh()->status);
        }
    }

    public function test_trip_payments_are_immutable_and_scoped_by_account(): void
    {
        $admin = User::where('email', 'admin@transporteruizpino.com')->firstOrFail();
        $operador = User::where('email', 'operador@transporteruizpino.com')->firstOrFail();
        $consulta = User::where('email', 'consulta@transporteruizpino.com')->firstOrFail();

        $cta1 = BankAccount::where('code', 'CTA1')->firstOrFail();
        $cta2 = BankAccount::where('code', 'CTA2')->firstOrFail();
        $client = Client::create(['name' => 'Cliente Scope']);

        $pocket1 = Pocket::create(['bank_account_id' => $cta1->id, 'name' => 'P1']);
        $pocket2 = Pocket::create(['bank_account_id' => $cta2->id, 'name' => 'P2']);

        $ledger = app(LedgerService::class);
        $ledger->deposit($pocket1, 500000, $admin);
        $ledger->deposit($pocket2, 500000, $admin);

        $vehicle = Vehicle::create(['plate' => 'SCP001', 'ownership_type' => VehicleOwnershipType::Propio]);
        $trip = Trip::create(app(TripService::class)->prepareNewTripData([
            'vehicle_id' => $vehicle->id,
            'client_id' => $client->id,
            'origin' => 'Bogotá',
            'destination' => 'Cartagena',
            'trip_date' => now()->toDateString(),
            'freight_value' => 600000,
        ], $admin));

        $paymentService = app(TripPaymentService::class);
        $pay1 = $paymentService->registerPayment($trip, $cta1, $pocket1, TripPaymentType::Adelanto, 200000, $admin);
        $paymentService->registerPayment($trip, $cta2, $pocket2, TripPaymentType::AbonoParcial, 150000, $admin);

        try {
            $pay1->update(['amount' => 1]);
            $this->fail('Se esperaba ImmutableLedgerException al actualizar.');
        } catch (ImmutableLedgerException) {
            $this->assertSame('200000.00', $pay1->fresh()->amount);
        }

        try {
            $pay1->delete();
            $this->fail('Se esperaba ImmutableLedgerException al eliminar.');
        } catch (ImmutableLedgerException) {
            $this->assertDatabaseHas('trip_payments', ['id' => $pay1->id]);
        }

        $this->actingAs($admin);
        $this->assertSame(2, TripPaymentResource::getEloquentQuery()->count());

        $this->actingAs($operador);
        $this->assertSame(1, TripPaymentResource::getEloquentQuery()->count());

        $this->actingAs($consulta);
        $this->assertSame(1, TripPaymentResource::getEloquentQuery()->count());
    }

    public function test_phase_three_filament_pages_render_in_light_mode(): void
    {
        $admin = User::where('email', 'admin@transporteruizpino.com')->firstOrFail();
        $client = Client::create(['name' => 'Cliente UI']);
        $vehicle = Vehicle::create(['plate' => 'UIO777', 'ownership_type' => VehicleOwnershipType::Tercero]);
        $trip = Trip::create(app(TripService::class)->prepareNewTripData([
            'vehicle_id' => $vehicle->id,
            'client_id' => $client->id,
            'origin' => 'Bogotá',
            'destination' => 'Pereira',
            'trip_date' => now()->toDateString(),
            'freight_value' => 450000,
        ], $admin));

        $this->actingAs($admin)
            ->get('http://' . config('app.admin_domain') . '/vehicles')
            ->assertOk()
            ->assertSee('UIO777');

        $this->actingAs($admin)
            ->get('http://' . config('app.admin_domain') . '/vehicles/' . $vehicle->id)
            ->assertOk()
            ->assertSee('Viajes de la Placa')
            ->assertSee('Pagos y Adelantos de la Placa');

        $this->actingAs($admin)
            ->get('http://' . config('app.admin_domain') . '/trips')
            ->assertOk()
            ->assertSee('VJ-0001');

        $this->actingAs($admin)
            ->get('http://' . config('app.admin_domain') . '/trips/' . $trip->id)
            ->assertOk()
            ->assertSee('Historial de Pagos y Adelantos');

        $this->actingAs($admin)
            ->get('http://' . config('app.admin_domain') . '/trip-payments')
            ->assertOk()
            ->assertSee('Pagos a Placas');
    }
}
