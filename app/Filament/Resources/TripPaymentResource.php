<?php

namespace App\Filament\Resources;

use App\Enums\TripPaymentType;
use App\Filament\Resources\TripPaymentResource\Pages;
use App\Models\BankAccount;
use App\Models\TripPayment;
use App\Models\User;
use App\Services\BankAccountAccessService;
use App\Services\TripPaymentService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;

class TripPaymentResource extends Resource
{
    protected static ?string $model = TripPayment::class;

    protected static ?string $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $navigationGroup = 'Finanzas';

    protected static ?string $navigationLabel = 'Pagos a Placas';

    protected static ?string $modelLabel = 'Pago a Placa';

    protected static ?string $pluralModelLabel = 'Pagos a Placas';

    protected static ?int $navigationSort = 3;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        /** @var User|null $user */
        $user = auth()->user();

        return app(TripPaymentService::class)
            ->scopeVisibleForUser(parent::getEloquentQuery(), $user)
            ->with(['trip', 'vehicle', 'bankAccount', 'pocket', 'user']);
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Detalle del pago (solo lectura)')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Placeholder::make('trip')
                            ->label('Viaje')
                            ->content(fn (TripPayment $record): string => $record->trip->trip_code),
                        Forms\Components\Placeholder::make('vehicle')
                            ->label('Placa')
                            ->content(fn (TripPayment $record): string => $record->vehicle->plate),
                        Forms\Components\Placeholder::make('payment_type')
                            ->label('Tipo de pago')
                            ->content(fn (TripPayment $record): string => $record->payment_type->getLabel() ?? $record->payment_type->value),
                        Forms\Components\Placeholder::make('payment_date')
                            ->label('Fecha de pago')
                            ->content(fn (TripPayment $record): string => $record->payment_date?->format('d/m/Y') ?? '—'),
                        Forms\Components\Placeholder::make('bank_account')
                            ->label('Cuenta bancaria')
                            ->content(fn (TripPayment $record): string => "{$record->bankAccount->code} - {$record->bankAccount->name}"),
                        Forms\Components\Placeholder::make('pocket')
                            ->label('Bolsillo')
                            ->content(fn (TripPayment $record): string => $record->pocket->name),
                        Forms\Components\Placeholder::make('amount')
                            ->label('Monto (COP)')
                            ->content(fn (TripPayment $record): string => '$ ' . number_format((float) $record->amount, 2, ',', '.')),
                        Forms\Components\Placeholder::make('user')
                            ->label('Registrado por')
                            ->content(fn (TripPayment $record): string => $record->user?->name ?? '—'),
                        Forms\Components\Placeholder::make('reference')
                            ->label('Referencia')
                            ->content(fn (TripPayment $record): string => $record->reference ?: '—'),
                        Forms\Components\Placeholder::make('notes')
                            ->label('Observaciones')
                            ->content(fn (TripPayment $record): string => $record->notes ?: '—')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->striped()
            ->columns([
                Tables\Columns\TextColumn::make('payment_date')
                    ->label('Fecha')
                    ->date('d/m/Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('trip.trip_code')
                    ->label('Viaje / Placa')
                    ->weight('semibold')
                    ->description(fn (TripPayment $record): string => "Placa: {$record->vehicle->plate}")
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('payment_type')
                    ->label('Tipo')
                    ->badge()
                    ->sortable(),
                Tables\Columns\TextColumn::make('bankAccount.code')
                    ->label('Cuenta / Bolsillo')
                    ->badge()
                    ->color('primary')
                    ->description(fn (TripPayment $record): string => $record->pocket->name)
                    ->sortable(),
                Tables\Columns\TextColumn::make('amount')
                    ->label('Monto')
                    ->money('COP', locale: 'es_CO')
                    ->weight('bold')
                    ->alignEnd()
                    ->sortable(),
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Usuario')
                    ->toggleable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('vehicle_id')
                    ->label('Placa')
                    ->relationship('vehicle', 'plate')
                    ->searchable()
                    ->preload(),
                Tables\Filters\SelectFilter::make('bank_account_id')
                    ->label('Cuenta bancaria')
                    ->options(function (): array {
                        /** @var User|null $user */
                        $user = auth()->user();

                        return app(BankAccountAccessService::class)
                            ->scopeVisibleForUser(BankAccount::query(), $user)
                            ->orderBy('code')
                            ->pluck('name', 'id')
                            ->all();
                    }),
                Tables\Filters\SelectFilter::make('payment_type')
                    ->label('Tipo de pago')
                    ->options(TripPaymentType::class),
                Tables\Filters\Filter::make('payment_date')
                    ->label('Rango de fechas')
                    ->form([
                        Forms\Components\DatePicker::make('from')->label('Desde'),
                        Forms\Components\DatePicker::make('until')->label('Hasta'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $q, $date): Builder => $q->whereDate('payment_date', '>=', $date))
                            ->when($data['until'] ?? null, fn (Builder $q, $date): Builder => $q->whereDate('payment_date', '<=', $date));
                    }),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()->label('Detalle'),
                Tables\Actions\Action::make('comprobante')
                    ->label('Comprobante')
                    ->icon('heroicon-o-paper-clip')
                    ->color('info')
                    ->url(fn (TripPayment $record): ?string => $record->receipt_path ? Storage::disk('public')->url($record->receipt_path) : null, shouldOpenInNewTab: true)
                    ->visible(fn (TripPayment $record): bool => filled($record->receipt_path)),
            ])
            ->bulkActions([])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTripPayments::route('/'),
        ];
    }
}
