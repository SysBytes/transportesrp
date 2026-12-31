<?php

namespace App\Filament\Resources\VehicleResource\RelationManagers;

use App\Models\TripPayment;
use App\Models\User;
use App\Services\TripPaymentService;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\On;

class TripPaymentsRelationManager extends RelationManager
{
    protected static string $relationship = 'tripPayments';

    protected static bool $isLazy = false;

    protected static ?string $title = 'Pagos y Adelantos de la Placa';

    protected static ?string $modelLabel = 'Pago';

    protected static ?string $pluralModelLabel = 'Pagos';

    public function isReadOnly(): bool
    {
        return true;
    }

    #[On('trip-payments-updated')]
    public function refreshPayments(): void {}

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query): Builder {
                /** @var User|null $user */
                $user = auth()->user();

                return app(TripPaymentService::class)
                    ->scopeVisibleForUser($query, $user)
                    ->with(['trip', 'bankAccount', 'pocket', 'user'])
                    ->orderByDesc('payment_date')
                    ->orderByDesc('id');
            })
            ->striped()
            ->columns([
                Tables\Columns\TextColumn::make('payment_date')
                    ->label('Fecha')
                    ->date('d/m/Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('trip.trip_code')
                    ->label('Viaje')
                    ->badge()
                    ->color('primary'),
                Tables\Columns\TextColumn::make('payment_type')
                    ->label('Tipo')
                    ->badge(),
                Tables\Columns\TextColumn::make('bankAccount.code')
                    ->label('Cuenta / Bolsillo')
                    ->badge()
                    ->color('gray')
                    ->description(fn (TripPayment $record): string => $record->pocket->name),
                Tables\Columns\TextColumn::make('amount')
                    ->label('Monto')
                    ->money('COP', locale: 'es_CO')
                    ->weight('bold')
                    ->alignEnd(),
                Tables\Columns\TextColumn::make('reference')
                    ->label('Referencia')
                    ->placeholder('—')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Registrado por')
                    ->toggleable(),
            ])
            ->actions([
                Tables\Actions\Action::make('comprobante')
                    ->label('Comprobante')
                    ->icon('heroicon-o-paper-clip')
                    ->color('info')
                    ->url(fn (TripPayment $record): ?string => $record->receipt_path ? Storage::disk('public')->url($record->receipt_path) : null, shouldOpenInNewTab: true)
                    ->visible(fn (TripPayment $record): bool => filled($record->receipt_path)),
            ])
            ->headerActions([])
            ->bulkActions([]);
    }
}
