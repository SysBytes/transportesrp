<?php

namespace Tests\Feature;

use App\Enums\PocketTransactionType;
use App\Exceptions\ImmutableLedgerException;
use App\Exceptions\InsufficientPocketBalanceException;
use App\Exceptions\InvalidLedgerOperationException;
use App\Filament\Resources\PocketResource;
use App\Filament\Resources\PocketTransactionResource;
use App\Models\BankAccount;
use App\Models\Client;
use App\Models\Pocket;
use App\Models\PocketTransaction;
use App\Models\User;
use App\Services\LedgerService;
use App\Services\PocketAccessService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseTwoLedgerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_account_balance_equals_sum_of_client_pockets(): void
    {
        $admin = User::where('email', 'admin@transporteruizpino.com')->firstOrFail();
        $cta1 = BankAccount::where('code', 'CTA1')->firstOrFail();

        $clientA = Client::create(['name' => 'Cliente A', 'nit_or_document' => '900111222-1']);
        $clientB = Client::create(['name' => 'Cliente B', 'nit_or_document' => '900333444-2']);

        $pocketA = Pocket::create([
            'bank_account_id' => $cta1->id,
            'client_id' => $clientA->id,
            'name' => 'Bolsillo Cliente A',
        ]);

        $pocketB = Pocket::create([
            'bank_account_id' => $cta1->id,
            'client_id' => $clientB->id,
            'name' => 'Bolsillo Cliente B',
        ]);

        $ledger = app(LedgerService::class);

        $txA = $ledger->deposit($pocketA, '100000.00', $admin, 'DEP-001', 'Anticipo Cliente A');
        $txB = $ledger->deposit($pocketB, '99000.00', $admin, 'DEP-002', 'Anticipo Cliente B');

        $cta1->refresh();
        $pocketA->refresh();
        $pocketB->refresh();

        $this->assertSame('100000.00', $pocketA->balance);
        $this->assertSame('99000.00', $pocketB->balance);
        $this->assertSame('199000.00', $cta1->current_balance);
        $this->assertSame(
            '199000.00',
            number_format((float) $cta1->pockets()->sum('balance'), 2, '.', ''),
        );

        $this->assertSame(PocketTransactionType::Deposit, $txA->type);
        $this->assertSame('0.00', $txA->balance_before);
        $this->assertSame('100000.00', $txA->balance_after);
        $this->assertSame('0.00', $txB->balance_before);
        $this->assertSame('99000.00', $txB->balance_after);
    }

    public function test_withdraw_updates_balances_and_rejects_insufficient_funds(): void
    {
        $operador = User::where('email', 'operador@transporteruizpino.com')->firstOrFail();
        $cta1 = BankAccount::where('code', 'CTA1')->firstOrFail();
        $client = Client::create(['name' => 'Cliente Carga']);

        $pocket = Pocket::create([
            'bank_account_id' => $cta1->id,
            'client_id' => $client->id,
            'name' => 'Bolsillo Operativo',
        ]);

        $ledger = app(LedgerService::class);
        $ledger->deposit($pocket, 100000, $operador, 'DEP-100');

        $withdrawTx = $ledger->withdraw(
            $pocket,
            35000,
            $operador,
            PocketTransactionType::TripAdvance,
            'ANT-001',
            'Anticipo conductor',
        );

        $pocket->refresh();
        $cta1->refresh();

        $this->assertSame('65000.00', $pocket->balance);
        $this->assertSame('65000.00', $cta1->current_balance);
        $this->assertSame('100000.00', $withdrawTx->balance_before);
        $this->assertSame('65000.00', $withdrawTx->balance_after);

        try {
            $ledger->withdraw($pocket, 70000, $operador, PocketTransactionType::Withdrawal, 'RET-FAIL');
            $this->fail('Se esperaba InsufficientPocketBalanceException.');
        } catch (InsufficientPocketBalanceException $e) {
            $this->assertStringContainsString('Saldo insuficiente', $e->getMessage());
        }

        $pocket->refresh();
        $cta1->refresh();
        $this->assertSame('65000.00', $pocket->balance);
        $this->assertSame('65000.00', $cta1->current_balance);
        $this->assertSame(2, PocketTransaction::count());
    }

    public function test_transfer_within_same_account_preserves_bank_account_balance(): void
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

        $result = $ledger->transferBetweenPockets($pocketA, $pocketB, 25000, $admin, 'TR-001', 'Reasignación interna');

        $cta1->refresh();
        $pocketA->refresh();
        $pocketB->refresh();

        $this->assertSame('75000.00', $pocketA->balance);
        $this->assertSame('124000.00', $pocketB->balance);
        $this->assertSame('199000.00', $cta1->current_balance);
        $this->assertSame(PocketTransactionType::TransferOut, $result['out']->type);
        $this->assertSame(PocketTransactionType::TransferIn, $result['in']->type);
    }

    public function test_cross_account_transfer_respects_user_account_assignments(): void
    {
        $admin = User::where('email', 'admin@transporteruizpino.com')->firstOrFail();
        $operador = User::where('email', 'operador@transporteruizpino.com')->firstOrFail();
        $cta1 = BankAccount::where('code', 'CTA1')->firstOrFail();
        $cta2 = BankAccount::where('code', 'CTA2')->firstOrFail();

        $source = Pocket::create(['bank_account_id' => $cta1->id, 'name' => 'Fondo CTA1']);
        $destination = Pocket::create(['bank_account_id' => $cta2->id, 'name' => 'Fondo CTA2']);

        $ledger = app(LedgerService::class);
        $ledger->deposit($source, 150000, $admin);

        // Operador solo tiene CTA1 asignada -> no puede transferir hacia CTA2
        try {
            $ledger->transferBetweenPockets($source, $destination, 50000, $operador, 'TR-DENY');
            $this->fail('Se esperaba InvalidLedgerOperationException.');
        } catch (InvalidLedgerOperationException) {
            $this->assertSame('150000.00', $source->fresh()->balance);
            $this->assertSame('0.00', $destination->fresh()->balance);
        }

        // Admin sí tiene acceso a ambas cuentas
        $ledger->transferBetweenPockets($source, $destination, 50000, $admin, 'TR-OK');

        $this->assertSame('100000.00', $source->fresh()->balance);
        $this->assertSame('100000.00', $cta1->fresh()->current_balance);
        $this->assertSame('50000.00', $destination->fresh()->balance);
        $this->assertSame('50000.00', $cta2->fresh()->current_balance);
    }

    public function test_pocket_transactions_are_immutable(): void
    {
        $admin = User::where('email', 'admin@transporteruizpino.com')->firstOrFail();
        $cta1 = BankAccount::where('code', 'CTA1')->firstOrFail();
        $pocket = Pocket::create(['bank_account_id' => $cta1->id, 'name' => 'Utilidad Empresa', 'is_company_profit' => true]);

        $tx = app(LedgerService::class)->deposit($pocket, 50000, $admin, 'DEP-IMM');

        try {
            $tx->update(['amount' => 1]);
            $this->fail('Se esperaba ImmutableLedgerException al actualizar.');
        } catch (ImmutableLedgerException) {
            $this->assertSame('50000.00', $tx->fresh()->amount);
        }

        try {
            $tx->delete();
            $this->fail('Se esperaba ImmutableLedgerException al eliminar.');
        } catch (ImmutableLedgerException) {
            $this->assertDatabaseHas('pocket_transactions', ['id' => $tx->id]);
        }
    }

    public function test_pocket_unique_client_per_bank_account_allows_multiple_null_clients(): void
    {
        $cta1 = BankAccount::where('code', 'CTA1')->firstOrFail();
        $client = Client::create(['name' => 'Cliente Único']);

        Pocket::create(['bank_account_id' => $cta1->id, 'client_id' => $client->id, 'name' => 'Cliente 1']);
        Pocket::create(['bank_account_id' => $cta1->id, 'client_id' => null, 'name' => 'Utilidad 1', 'is_company_profit' => true]);
        Pocket::create(['bank_account_id' => $cta1->id, 'client_id' => null, 'name' => 'Reserva General']);

        $this->expectException(QueryException::class);

        Pocket::create(['bank_account_id' => $cta1->id, 'client_id' => $client->id, 'name' => 'Cliente Duplicado']);
    }

    public function test_filament_resources_and_consulta_role_respect_account_scope(): void
    {
        $admin = User::where('email', 'admin@transporteruizpino.com')->firstOrFail();
        $operador = User::where('email', 'operador@transporteruizpino.com')->firstOrFail();
        $consulta = User::where('email', 'consulta@transporteruizpino.com')->firstOrFail();
        $cta1 = BankAccount::where('code', 'CTA1')->firstOrFail();
        $cta2 = BankAccount::where('code', 'CTA2')->firstOrFail();

        $pocket1 = Pocket::create(['bank_account_id' => $cta1->id, 'name' => 'Bolsillo CTA1']);
        $pocket2 = Pocket::create(['bank_account_id' => $cta2->id, 'name' => 'Bolsillo CTA2']);

        $ledger = app(LedgerService::class);
        $ledger->deposit($pocket1, 10000, $admin);
        $ledger->deposit($pocket2, 20000, $admin);

        $this->actingAs($admin);
        $this->assertEqualsCanonicalizing(
            ['Bolsillo CTA1', 'Bolsillo CTA2'],
            PocketResource::getEloquentQuery()->pluck('name')->all(),
        );
        $this->assertSame(2, PocketTransactionResource::getEloquentQuery()->count());

        $this->actingAs($operador);
        $this->assertSame(
            ['Bolsillo CTA1'],
            PocketResource::getEloquentQuery()->pluck('name')->all(),
        );
        $this->assertSame(1, PocketTransactionResource::getEloquentQuery()->count());

        $this->actingAs($consulta);
        $this->assertSame(
            ['Bolsillo CTA2'],
            PocketResource::getEloquentQuery()->pluck('name')->all(),
        );
        $this->assertSame(1, PocketTransactionResource::getEloquentQuery()->count());

        $accessService = app(PocketAccessService::class);
        $this->assertTrue($accessService->canUserViewPocket($consulta, $pocket2));
        $this->assertFalse($accessService->canUserOperatePocket($consulta, $pocket2));
    }

    public function test_phase_two_filament_pages_render_in_light_mode(): void
    {
        $admin = User::where('email', 'admin@transporteruizpino.com')->firstOrFail();
        $cta1 = BankAccount::where('code', 'CTA1')->firstOrFail();
        $pocket = Pocket::create(['bank_account_id' => $cta1->id, 'name' => 'Bolsillo Principal']);

        $this->actingAs($admin)
            ->get('http://' . config('app.admin_domain') . '/clients')
            ->assertOk()
            ->assertSee('Clientes');

        $this->actingAs($admin)
            ->get('http://' . config('app.admin_domain') . '/pockets')
            ->assertOk()
            ->assertSee('Bolsillo Principal');

        $this->actingAs($admin)
            ->get('http://' . config('app.admin_domain') . '/pockets/' . $pocket->id)
            ->assertOk()
            ->assertSee('Extracto del Bolsillo');

        $this->actingAs($admin)
            ->get('http://' . config('app.admin_domain') . '/pocket-transactions')
            ->assertOk()
            ->assertSee('Movimientos');
    }
}
