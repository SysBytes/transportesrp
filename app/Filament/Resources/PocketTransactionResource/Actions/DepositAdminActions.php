<?php

namespace App\Filament\Resources\PocketTransactionResource\Actions;

use App\Enums\PocketTransactionType;
use App\Exceptions\InsufficientPocketBalanceException;
use App\Exceptions\InvalidLedgerOperationException;
use App\Models\PocketTransaction;
use App\Models\User;
use App\Services\LedgerService;
use App\Support\MoneyInput;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Tables\Actions\Action as TableAction;
use Livewire\Component;

class DepositAdminActions
{
    /**
     * @return array<int, TableAction>
     */
    public static function tableActions(): array
    {
        return [
            static::editDepositAction(),
            static::deleteDepositAction(),
        ];
    }

    public static function editDepositAction(): TableAction
    {
        return TableAction::make('edit_deposit')
            ->label('Editar')
            ->icon('heroicon-o-pencil-square')
            ->color('warning')
            ->modalHeading('Editar Depósito')
            ->modalDescription('Al guardar se recalcularán automáticamente los saldos del bolsillo, del historial posterior y de la cuenta bancaria.')
            ->modalSubmitActionLabel('Guardar cambios')
            ->visible(fn (PocketTransaction $record): bool => static::canManageDeposit($record))
            ->fillForm(fn (PocketTransaction $record): array => [
                'amount' => $record->amount,
                'reference' => $record->reference,
                'description' => $record->description,
                'attachment_path' => $record->attachment_path,
            ])
            ->form([
                MoneyInput::make('amount', min: 0.01)
                    ->label('Monto (COP)')
                    ->required(),
                Forms\Components\TextInput::make('reference')
                    ->label('Referencia / Comprobante')
                    ->maxLength(255),
                Forms\Components\Textarea::make('description')
                    ->label('Descripción')
                    ->rows(2)
                    ->maxLength(1000),
                Forms\Components\FileUpload::make('attachment_path')
                    ->label('Comprobante adjunto')
                    ->disk('public')
                    ->directory('pocket-attachments')
                    ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/webp'])
                    ->maxSize(5120)
                    ->openable()
                    ->downloadable(),
            ])
            ->action(function (array $data, PocketTransaction $record, TableAction $action, Component $livewire): void {
                /** @var User|null $actor */
                $actor = auth()->user();

                if (! $actor) {
                    $action->halt();

                    return;
                }

                try {
                    app(LedgerService::class)->updateDeposit(
                        transaction: $record,
                        amount: $data['amount'],
                        actor: $actor,
                        reference: $data['reference'] ?? null,
                        description: $data['description'] ?? null,
                        attachmentPath: $data['attachment_path'] ?? null,
                    );

                    $livewire->dispatch('pocket-ledger-updated');

                    Notification::make()
                        ->success()
                        ->title('Depósito actualizado')
                        ->body('Se recalcularon los saldos del bolsillo y de la cuenta bancaria.')
                        ->send();
                } catch (InsufficientPocketBalanceException|InvalidLedgerOperationException $e) {
                    Notification::make()
                        ->danger()
                        ->title('No se pudo actualizar el depósito')
                        ->body($e->getMessage())
                        ->send();

                    $action->halt();
                }
            });
    }

    public static function deleteDepositAction(): TableAction
    {
        return TableAction::make('delete_deposit')
            ->label('Eliminar')
            ->icon('heroicon-o-trash')
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading('Eliminar Depósito')
            ->modalDescription('Esta acción eliminará el depósito, recalculará los saldos del bolsillo y de la cuenta bancaria, y borrará el comprobante bancario adjunto si existe. No se permitirá si algún retiro posterior quedara con saldo negativo.')
            ->modalSubmitActionLabel('Sí, eliminar depósito')
            ->visible(fn (PocketTransaction $record): bool => static::canManageDeposit($record))
            ->action(function (PocketTransaction $record, TableAction $action, Component $livewire): void {
                /** @var User|null $actor */
                $actor = auth()->user();

                if (! $actor) {
                    $action->halt();

                    return;
                }

                try {
                    app(LedgerService::class)->deleteDeposit($record, $actor);

                    $livewire->dispatch('pocket-ledger-updated');

                    Notification::make()
                        ->success()
                        ->title('Depósito eliminado')
                        ->body('Se ajustaron los saldos y se eliminó el comprobante asociado.')
                        ->send();
                } catch (InsufficientPocketBalanceException|InvalidLedgerOperationException $e) {
                    Notification::make()
                        ->danger()
                        ->title('No se pudo eliminar el depósito')
                        ->body($e->getMessage())
                        ->send();

                    $action->halt();
                }
            });
    }

    protected static function canManageDeposit(PocketTransaction $record): bool
    {
        /** @var User|null $user */
        $user = auth()->user();

        return (bool) $user?->is_active
            && (bool) $user?->isAdmin()
            && $record->type === PocketTransactionType::Deposit;
    }
}
