<?php

namespace Tests\Feature;

use App\Enums\PocketTransactionType;
use App\Exceptions\ImmutableLedgerException;
use App\Exceptions\InsufficientPocketBalanceException;
use App\Exceptions\InvalidLedgerOperationException;
use App\Models\BankAccount;
use App\Models\Client;
use App\Models\Pocket;
use App\Models\User;
use App\Services\LedgerService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DepositAdminManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_admin_can_edit_deposit_recalculate_balances_and_replace_attachment(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('pocket-attachments/old-receipt.pdf', 'old-content');
        Storage::disk('public')->put('pocket-attachments/new-receipt.pdf', 'new-content');

        $admin = User::where('email', 'admin@transporteruizpino.com')->firstOrFail();
        $cta1 = BankAccount::where('code', 'CTA1')->firstOrFail();
        $client = Client::create(['name' => 'Cliente Edición']);
        $pocket = Pocket::create(['bank_account_id' => $cta1->id, 'client_id' => $client->id, 'name' => 'Bolsillo Cliente']);

        $ledger = app(LedgerService::class);
        $deposit1 = $ledger->deposit($pocket, 100000, $admin, 'DEP-1', 'Inicial', 'pocket-attachments/old-receipt.pdf');
        $withdraw = $ledger->withdraw($pocket, 40000, $admin, PocketTransactionType::Withdrawal, 'RET-1');
        $deposit2 = $ledger->deposit($pocket, 50000, $admin, 'DEP-2');

        // Admin reduce deposit1 de 100.000 a 80.000 y reemplaza comprobante
        $updated = $ledger->updateDeposit(
            transaction: $deposit1,
            amount: 80000,
            actor: $admin,
            reference: 'DEP-1-CORREGIDO',
            description: 'Corregido',
            attachmentPath: 'pocket-attachments/new-receipt.pdf',
        );

        $this->assertSame('80000.00', $updated->amount);
        $this->assertSame('0.00', $updated->balance_before);
        $this->assertSame('80000.00', $updated->balance_after);
        $this->assertSame('DEP-1-CORREGIDO', $updated->reference);

        $withdraw->refresh();
        $deposit2->refresh();

        $this->assertSame('80000.00', $withdraw->balance_before);
        $this->assertSame('40000.00', $withdraw->balance_after);
        $this->assertSame('40000.00', $deposit2->balance_before);
        $this->assertSame('90000.00', $deposit2->balance_after);

        $this->assertSame('90000.00', $pocket->fresh()->balance);
        $this->assertSame('90000.00', $cta1->fresh()->current_balance);

        Storage::disk('public')->assertMissing('pocket-attachments/old-receipt.pdf');
        Storage::disk('public')->assertExists('pocket-attachments/new-receipt.pdf');
    }

    public function test_admin_can_delete_deposit_recalculate_balances_and_delete_attachment(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('pocket-attachments/to-delete.pdf', 'pdf-bytes');

        $admin = User::where('email', 'admin@transporteruizpino.com')->firstOrFail();
        $cta1 = BankAccount::where('code', 'CTA1')->firstOrFail();
        $pocket = Pocket::create(['bank_account_id' => $cta1->id, 'name' => 'Bolsillo A']);

        $ledger = app(LedgerService::class);
        $dep1 = $ledger->deposit($pocket, 100000, $admin, 'DEP-ERR', 'Equivocado', 'pocket-attachments/to-delete.pdf');
        $dep2 = $ledger->deposit($pocket, 50000, $admin, 'DEP-OK');

        $ledger->deleteDeposit($dep1, $admin);

        $this->assertDatabaseMissing('pocket_transactions', ['id' => $dep1->id]);
        $this->assertSame('0.00', $dep2->fresh()->balance_before);
        $this->assertSame('50000.00', $dep2->fresh()->balance_after);
        $this->assertSame('50000.00', $pocket->fresh()->balance);
        $this->assertSame('50000.00', $cta1->fresh()->current_balance);

        Storage::disk('public')->assertMissing('pocket-attachments/to-delete.pdf');
    }

    public function test_deleting_or_reducing_deposit_that_causes_negative_history_rolls_back_and_keeps_receipt(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('pocket-attachments/protected.pdf', 'pdf-bytes');

        $admin = User::where('email', 'admin@transporteruizpino.com')->firstOrFail();
        $cta1 = BankAccount::where('code', 'CTA1')->firstOrFail();
        $pocket = Pocket::create(['bank_account_id' => $cta1->id, 'name' => 'Bolsillo Protegido']);

        $ledger = app(LedgerService::class);
        $dep = $ledger->deposit($pocket, 100000, $admin, 'DEP-1', null, 'pocket-attachments/protected.pdf');
        $ledger->withdraw($pocket, 60000, $admin, PocketTransactionType::Withdrawal, 'RET-1');

        try {
            $ledger->deleteDeposit($dep, $admin);
            $this->fail('Se esperaba InsufficientPocketBalanceException al eliminar depósito usado.');
        } catch (InsufficientPocketBalanceException) {
            $this->assertDatabaseHas('pocket_transactions', ['id' => $dep->id]);
            $this->assertSame('40000.00', $pocket->fresh()->balance);
            $this->assertSame('40000.00', $cta1->fresh()->current_balance);
            Storage::disk('public')->assertExists('pocket-attachments/protected.pdf');
        }

        try {
            $ledger->updateDeposit($dep, 50000, $admin, 'DEP-1', null, 'pocket-attachments/protected.pdf');
            $this->fail('Se esperaba InsufficientPocketBalanceException al reducir por debajo de retiros.');
        } catch (InsufficientPocketBalanceException) {
            $this->assertSame('100000.00', $dep->fresh()->amount);
            $this->assertSame('40000.00', $pocket->fresh()->balance);
        }
    }

    public function test_non_admin_and_non_deposit_mutations_are_blocked(): void
    {
        $admin = User::where('email', 'admin@transporteruizpino.com')->firstOrFail();
        $operador = User::where('email', 'operador@transporteruizpino.com')->firstOrFail();
        $consulta = User::where('email', 'consulta@transporteruizpino.com')->firstOrFail();
        $cta1 = BankAccount::where('code', 'CTA1')->firstOrFail();
        $pocket = Pocket::create(['bank_account_id' => $cta1->id, 'name' => 'Bolsillo Seguridad']);

        $ledger = app(LedgerService::class);
        $dep = $ledger->deposit($pocket, 100000, $admin);
        $withdraw = $ledger->withdraw($pocket, 20000, $admin);

        try {
            $ledger->updateDeposit($dep, 90000, $operador);
            $this->fail('Operador no debería poder editar depósitos.');
        } catch (InvalidLedgerOperationException) {
            $this->assertSame('100000.00', $dep->fresh()->amount);
        }

        try {
            $ledger->deleteDeposit($dep, $consulta);
            $this->fail('Consulta no debería poder eliminar depósitos.');
        } catch (InvalidLedgerOperationException) {
            $this->assertDatabaseHas('pocket_transactions', ['id' => $dep->id]);
        }

        try {
            $ledger->deleteDeposit($withdraw, $admin);
            $this->fail('Admin no debería poder eliminar retiros mediante deleteDeposit.');
        } catch (InvalidLedgerOperationException) {
            $this->assertDatabaseHas('pocket_transactions', ['id' => $withdraw->id]);
        }

        // Mutación directa de Eloquent sigue bloqueada
        $this->expectException(ImmutableLedgerException::class);
        $dep->delete();
    }
}
