<?php

namespace App\Filament\Resources\PocketResource\Actions;

use App\Enums\PocketTransactionType;
use App\Exceptions\InsufficientPocketBalanceException;
use App\Exceptions\InvalidLedgerOperationException;
use App\Models\Pocket;
use App\Models\User;
use App\Services\LedgerService;
use App\Services\PocketAccessService;
use App\Support\MoneyInput;
use Filament\Actions\Action as PageAction;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Tables\Actions\Action as TableAction;
use Livewire\Component;

class PocketLedgerActions
{
    /**
     * @return array<int, TableAction>
     */
    public static function tableActions(): array
    {
        return [
            static::configureDeposit(TableAction::make('deposit')),
            static::configureWithdraw(TableAction::make('withdraw')),
            static::configureTransfer(TableAction::make('transfer')),
        ];
    }

    /**
     * @return array<int, PageAction>
     */
    public static function headerActions(): array
    {
        return [
            static::configureDeposit(PageAction::make('deposit')),
            static::configureWithdraw(PageAction::make('withdraw')),
            static::configureTransfer(PageAction::make('transfer')),
        ];
    }

    /**
     * @template T of PageAction|TableAction
     *
     * @param  T  $action
     * @return T
     */
    protected static function configureDeposit(PageAction|TableAction $action): PageAction|TableAction
    {
        return $action
            ->label('Registrar Depósito')
            ->icon('heroicon-o-arrow-down-tray')
            ->color('success')
            ->modalHeading(fn (Pocket $record): string => "Registrar Depósito — {$record->name}")
            ->modalDescription(fn (Pocket $record): string => 'Saldo actual: $ ' . number_format((float) $record->balance, 2, ',', '.') . ' COP')
            ->modalSubmitActionLabel('Registrar depósito')
            ->visible(fn (Pocket $record): bool => static::canOperate($record))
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
            ->action(function (array $data, Pocket $record, PageAction|TableAction $action, Component $livewire): void {
                /** @var User|null $actor */
                $actor = auth()->user();

                if (! $actor) {
                    $action->halt();

                    return;
                }

                try {
                    app(LedgerService::class)->deposit(
                        pocket: $record,
                        amount: $data['amount'],
                        actor: $actor,
                        reference: $data['reference'] ?? null,
                        description: $data['description'] ?? null,
                        attachmentPath: $data['attachment_path'] ?? null,
                    );

                    $record->refresh();
                    $livewire->dispatch('pocket-ledger-updated');

                    Notification::make()
                        ->success()
                        ->title('Depósito registrado')
                        ->body('Se actualizó el saldo del bolsillo y de la cuenta bancaria.')
                        ->send();
                } catch (InsufficientPocketBalanceException|InvalidLedgerOperationException $e) {
                    Notification::make()
                        ->danger()
                        ->title('No se pudo procesar el movimiento')
                        ->body($e->getMessage())
                        ->send();

                    $action->halt();
                }
            });
    }

    /**
     * @template T of PageAction|TableAction
     *
     * @param  T  $action
     * @return T
     */
    protected static function configureWithdraw(PageAction|TableAction $action): PageAction|TableAction
    {
        return $action
            ->label('Registrar Retiro / Salida')
            ->icon('heroicon-o-arrow-up-tray')
            ->color('danger')
            ->modalHeading(fn (Pocket $record): string => "Registrar Retiro / Salida — {$record->name}")
            ->modalDescription(fn (Pocket $record): string => 'Saldo disponible: $ ' . number_format((float) $record->balance, 2, ',', '.') . ' COP')
            ->modalSubmitActionLabel('Registrar salida')
            ->visible(fn (Pocket $record): bool => static::canOperate($record))
            ->form([
                Forms\Components\Select::make('type')
                    ->label('Tipo de salida')
                    ->options([
                        PocketTransactionType::Withdrawal->value => PocketTransactionType::Withdrawal->getLabel(),
                        PocketTransactionType::TripAdvance->value => PocketTransactionType::TripAdvance->getLabel(),
                        PocketTransactionType::TripPayment->value => PocketTransactionType::TripPayment->getLabel(),
                    ])
                    ->default(PocketTransactionType::Withdrawal->value)
                    ->required()
                    ->native(false),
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
            ->action(function (array $data, Pocket $record, PageAction|TableAction $action, Component $livewire): void {
                /** @var User|null $actor */
                $actor = auth()->user();

                if (! $actor) {
                    $action->halt();

                    return;
                }

                try {
                    app(LedgerService::class)->withdraw(
                        pocket: $record,
                        amount: $data['amount'],
                        actor: $actor,
                        type: PocketTransactionType::from($data['type']),
                        reference: $data['reference'] ?? null,
                        description: $data['description'] ?? null,
                        attachmentPath: $data['attachment_path'] ?? null,
                    );

                    $record->refresh();
                    $livewire->dispatch('pocket-ledger-updated');

                    Notification::make()
                        ->success()
                        ->title('Salida registrada')
                        ->body('Se descontó el saldo del bolsillo y de la cuenta bancaria.')
                        ->send();
                } catch (InsufficientPocketBalanceException|InvalidLedgerOperationException $e) {
                    Notification::make()
                        ->danger()
                        ->title('No se pudo procesar el movimiento')
                        ->body($e->getMessage())
                        ->send();

                    $action->halt();
                }
            });
    }

    /**
     * @template T of PageAction|TableAction
     *
     * @param  T  $action
     * @return T
     */
    protected static function configureTransfer(PageAction|TableAction $action): PageAction|TableAction
    {
        return $action
            ->label('Transferir entre Bolsillos')
            ->icon('heroicon-o-arrows-right-left')
            ->color('warning')
            ->modalHeading(fn (Pocket $record): string => "Transferir desde — {$record->name}")
            ->modalDescription(fn (Pocket $record): string => 'Saldo disponible: $ ' . number_format((float) $record->balance, 2, ',', '.') . ' COP')
            ->modalSubmitActionLabel('Ejecutar transferencia')
            ->visible(fn (Pocket $record): bool => static::canOperate($record))
            ->form([
                Forms\Components\Select::make('destination_pocket_id')
                    ->label('Bolsillo destino')
                    ->options(function (Pocket $record): array {
                        /** @var User|null $user */
                        $user = auth()->user();

                        return app(PocketAccessService::class)
                            ->scopeVisibleForUser(Pocket::query()->with('bankAccount'), $user)
                            ->where('is_active', true)
                            ->whereKeyNot($record->getKey())
                            ->orderBy('name')
                            ->get()
                            ->mapWithKeys(fn (Pocket $pocket): array => [
                                $pocket->getKey() => sprintf(
                                    '%s — %s (Saldo: $ %s)',
                                    $pocket->bankAccount->code,
                                    $pocket->name,
                                    number_format((float) $pocket->balance, 2, ',', '.'),
                                ),
                            ])
                            ->all();
                    })
                    ->searchable()
                    ->required()
                    ->native(false),
                MoneyInput::make('amount', min: 0.01)
                    ->label('Monto a transferir (COP)')
                    ->required(),
                Forms\Components\TextInput::make('reference')
                    ->label('Referencia')
                    ->maxLength(255),
                Forms\Components\Textarea::make('description')
                    ->label('Notas / Concepto')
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
            ->action(function (array $data, Pocket $record, PageAction|TableAction $action, Component $livewire): void {
                /** @var User|null $actor */
                $actor = auth()->user();

                if (! $actor) {
                    $action->halt();

                    return;
                }

                $destination = Pocket::query()->with('bankAccount')->find($data['destination_pocket_id']);

                if (! $destination) {
                    Notification::make()
                        ->danger()
                        ->title('Bolsillo destino no encontrado')
                        ->send();

                    $action->halt();

                    return;
                }

                try {
                    app(LedgerService::class)->transferBetweenPockets(
                        sourcePocket: $record,
                        destinationPocket: $destination,
                        amount: $data['amount'],
                        actor: $actor,
                        reference: $data['reference'] ?? null,
                        description: $data['description'] ?? null,
                        attachmentPath: $data['attachment_path'] ?? null,
                    );

                    $record->refresh();
                    $livewire->dispatch('pocket-ledger-updated');

                    Notification::make()
                        ->success()
                        ->title('Transferencia realizada')
                        ->body("Se transfirieron los fondos hacia \"{$destination->name}\".")
                        ->send();
                } catch (InsufficientPocketBalanceException|InvalidLedgerOperationException $e) {
                    Notification::make()
                        ->danger()
                        ->title('No se pudo procesar el movimiento')
                        ->body($e->getMessage())
                        ->send();

                    $action->halt();
                }
            });
    }

    protected static function canOperate(Pocket $record): bool
    {
        /** @var User|null $user */
        $user = auth()->user();

        return $record->is_active && app(PocketAccessService::class)->canUserOperatePocket($user, $record);
    }
}
