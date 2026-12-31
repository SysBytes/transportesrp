<?php

namespace App\Filament\Resources\TripResource\Actions;

use App\Enums\TripPaymentType;
use App\Exceptions\InsufficientPocketBalanceException;
use App\Exceptions\InvalidLedgerOperationException;
use App\Exceptions\InvalidTripOperationException;
use App\Models\BankAccount;
use App\Models\Pocket;
use App\Models\Trip;
use App\Models\User;
use App\Services\BankAccountAccessService;
use App\Services\TripPaymentService;
use App\Support\MoneyInput;
use Filament\Actions\Action as PageAction;
use Filament\Forms;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Notifications\Notification;
use Filament\Tables\Actions\Action as TableAction;
use Livewire\Component;

class RegisterTripPaymentModalAction
{
    public static function tableAction(): TableAction
    {
        return static::configure(TableAction::make('register_trip_payment'));
    }

    public static function headerAction(): PageAction
    {
        return static::configure(PageAction::make('register_trip_payment'));
    }

    /**
     * @template T of PageAction|TableAction
     *
     * @param  T  $action
     * @return T
     */
    protected static function configure(PageAction|TableAction $action): PageAction|TableAction
    {
        return $action
            ->label('Registrar Adelanto / Pago')
            ->icon('heroicon-o-banknotes')
            ->color('success')
            ->modalWidth('xl')
            ->modalHeading(fn (Trip $record): string => "Registrar Adelanto / Pago — {$record->trip_code}")
            ->modalDescription(function (Trip $record): string {
                $plate = $record->vehicle?->plate ?? '—';
                $freight = number_format((float) $record->freight_value, 2, ',', '.');
                $paid = number_format((float) $record->total_paid, 2, ',', '.');
                $due = number_format((float) $record->balance_due, 2, ',', '.');

                return "Placa: {$plate} · Flete: \$ {$freight} · Pagado: \$ {$paid} · Saldo pendiente: \$ {$due} COP";
            })
            ->modalSubmitActionLabel('Registrar pago')
            ->visible(fn (Trip $record): bool => static::canRegisterPayment($record))
            ->form([
                Forms\Components\Select::make('bank_account_id')
                    ->label('Cuenta bancaria origen')
                    ->options(function (): array {
                        /** @var User|null $user */
                        $user = auth()->user();

                        return app(BankAccountAccessService::class)
                            ->scopeVisibleForUser(BankAccount::query(), $user)
                            ->where('is_active', true)
                            ->orderBy('code')
                            ->get()
                            ->mapWithKeys(fn (BankAccount $account): array => [
                                $account->getKey() => sprintf(
                                    '%s — %s (Saldo: $ %s)',
                                    $account->code,
                                    $account->name,
                                    number_format((float) $account->current_balance, 2, ',', '.'),
                                ),
                            ])
                            ->all();
                    })
                    ->searchable()
                    ->required()
                    ->native(false)
                    ->live()
                    ->afterStateUpdated(fn (Set $set) => $set('pocket_id', null)),
                Forms\Components\Select::make('pocket_id')
                    ->label('Bolsillo origen')
                    ->options(function (Get $get): array {
                        $bankAccountId = $get('bank_account_id');

                        if (! $bankAccountId) {
                            return [];
                        }

                        return Pocket::query()
                            ->where('bank_account_id', $bankAccountId)
                            ->where('is_active', true)
                            ->orderBy('name')
                            ->get()
                            ->mapWithKeys(fn (Pocket $pocket): array => [
                                $pocket->getKey() => sprintf(
                                    '%s — Disponible: $ %s COP',
                                    $pocket->name,
                                    number_format((float) $pocket->balance, 2, ',', '.'),
                                ),
                            ])
                            ->all();
                    })
                    ->placeholder(fn (Get $get): string => $get('bank_account_id')
                        ? 'Selecciona un bolsillo'
                        : 'Primero selecciona una cuenta bancaria')
                    ->searchable()
                    ->required()
                    ->native(false)
                    ->live(),
                Forms\Components\Placeholder::make('pocket_live_balance')
                    ->label('Saldo disponible en vivo del bolsillo')
                    ->content(function (Get $get): string {
                        $pocketId = $get('pocket_id');

                        if (! $pocketId) {
                            return 'Selecciona un bolsillo para consultar su saldo.';
                        }

                        $pocket = Pocket::query()->find($pocketId);

                        return $pocket
                            ? '$ ' . number_format((float) $pocket->balance, 2, ',', '.') . ' COP'
                            : 'Bolsillo no encontrado.';
                    })
                    ->visible(fn (Get $get): bool => filled($get('pocket_id'))),
                Forms\Components\Select::make('payment_type')
                    ->label('Tipo de pago')
                    ->options(TripPaymentType::class)
                    ->default(TripPaymentType::Adelanto->value)
                    ->required()
                    ->native(false)
                    ->live()
                    ->afterStateUpdated(function (?string $state, Set $set, Trip $record): void {
                        if ($state === TripPaymentType::LiquidacionFinal->value) {
                            $set('amount', MoneyInput::format($record->balance_due));
                        }
                    }),
                MoneyInput::make(
                    name: 'amount',
                    min: 0.01,
                    max: fn (Trip $record): float => (float) $record->balance_due,
                )
                    ->label('Monto a pagar (COP)')
                    ->required(),
                Forms\Components\DatePicker::make('payment_date')
                    ->label('Fecha de pago')
                    ->default(now())
                    ->required(),
                Forms\Components\TextInput::make('reference')
                    ->label('Referencia bancaria')
                    ->maxLength(255),
                Forms\Components\FileUpload::make('receipt_path')
                    ->label('Comprobante de pago')
                    ->disk('public')
                    ->directory('trip-receipts')
                    ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/webp'])
                    ->maxSize(5120)
                    ->openable()
                    ->downloadable(),
                Forms\Components\Textarea::make('notes')
                    ->label('Observaciones')
                    ->rows(2)
                    ->maxLength(1000),
            ])
            ->action(function (array $data, Trip $record, PageAction|TableAction $action, Component $livewire): void {
                /** @var User|null $actor */
                $actor = auth()->user();

                if (! $actor) {
                    $action->halt();

                    return;
                }

                $bankAccount = BankAccount::query()->find($data['bank_account_id']);
                $pocket = Pocket::query()->find($data['pocket_id']);

                if (! $bankAccount || ! $pocket) {
                    Notification::make()
                        ->danger()
                        ->title('Cuenta o bolsillo no válido')
                        ->send();

                    $action->halt();

                    return;
                }

                try {
                    app(TripPaymentService::class)->registerPayment(
                        trip: $record,
                        bankAccount: $bankAccount,
                        pocket: $pocket,
                        paymentType: TripPaymentType::from($data['payment_type']),
                        amount: $data['amount'],
                        actor: $actor,
                        paymentDate: $data['payment_date'],
                        reference: $data['reference'] ?? null,
                        receiptPath: $data['receipt_path'] ?? null,
                        notes: $data['notes'] ?? null,
                    );

                    $record->refresh();
                    $livewire->dispatch('trip-payments-updated');

                    Notification::make()
                        ->success()
                        ->title('Pago registrado')
                        ->body("Se registró el pago del viaje {$record->trip_code} y se actualizó el saldo del bolsillo.")
                        ->send();
                } catch (InsufficientPocketBalanceException|InvalidLedgerOperationException|InvalidTripOperationException $e) {
                    Notification::make()
                        ->danger()
                        ->title('No se pudo registrar el pago')
                        ->body($e->getMessage())
                        ->send();

                    $action->halt();
                }
            });
    }

    protected static function canRegisterPayment(Trip $record): bool
    {
        /** @var User|null $user */
        $user = auth()->user();

        if (! $user || ! $user->is_active) {
            return false;
        }

        if (! $user->isAdmin() && ! $user->isOperador()) {
            return false;
        }

        return $record->status->canReceivePayments()
            && bccomp((string) $record->balance_due, '0.00', 2) === 1;
    }
}
