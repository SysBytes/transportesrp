<?php

namespace App\Filament\Resources\TripResource\RelationManagers;

use App\Models\TripPayment;
use App\Models\User;
use App\Services\TripPaymentService;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\On;

class PaymentsRelationManager extends RelationManager
{
    protected static string $relationship = 'payments';

    protected static bool $isLazy = false;

    protected static ?string $title = 'Historial de Pagos y Adelantos';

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
                    ->with(['bankAccount', 'pocket', 'user'])
                    ->orderByDesc('payment_date')
                    ->orderByDesc('id');
            })
            ->striped()
            ->columns([
                Tables\Columns\TextColumn::make('payment_date')
                    ->label('Fecha')
                    ->date('d/m/Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('payment_type')
                    ->label('Tipo')
                    ->badge(),
                Tables\Columns\TextColumn::make('bankAccount.code')
                    ->label('Cuenta / Bolsillo')
                    ->badge()
                    ->color('primary')
                    ->description(fn (TripPayment $record): string => $record->pocket->name),
                Tables\Columns\TextColumn::make('amount')
                    ->label('Monto')
                    ->money('COP', locale: 'es_CO')
                    ->weight('bold')
                    ->alignEnd(),
                Tables\Columns\TextColumn::make('reference')
                    ->label('Referencia')
                    ->placeholder('—')
                    ->description(fn (TripPayment $record): ?string => $record->notes)
                    ->wrap(),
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
