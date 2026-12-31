<?php

namespace App\Filament\Resources\VehicleResource\RelationManagers;

use App\Filament\Resources\TripResource;
use App\Filament\Resources\TripResource\Actions\RegisterTripPaymentModalAction;
use App\Models\Trip;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TripsRelationManager extends RelationManager
{
    protected static string $relationship = 'trips';

    protected static bool $isLazy = false;

    protected static ?string $title = 'Viajes de la Placa';

    protected static ?string $modelLabel = 'Viaje';

    protected static ?string $pluralModelLabel = 'Viajes';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['client', 'vehicle'])->orderByDesc('trip_date')->orderByDesc('id'))
            ->striped()
            ->columns([
                Tables\Columns\TextColumn::make('trip_code')
                    ->label('Código')
                    ->badge()
                    ->color('primary')
                    ->sortable(),
                Tables\Columns\TextColumn::make('trip_date')
                    ->label('Fecha')
                    ->date('d/m/Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('client.name')
                    ->label('Cliente')
                    ->weight('semibold')
                    ->description(fn (Trip $record): string => "{$record->origin} → {$record->destination}"),
                Tables\Columns\TextColumn::make('freight_value')
                    ->label('Flete')
                    ->money('COP', locale: 'es_CO')
                    ->alignEnd(),
                Tables\Columns\TextColumn::make('total_paid')
                    ->label('Pagado')
                    ->money('COP', locale: 'es_CO')
                    ->alignEnd(),
                Tables\Columns\TextColumn::make('balance_due')
                    ->label('Pendiente')
                    ->money('COP', locale: 'es_CO')
                    ->weight('bold')
                    ->alignEnd(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Estado')
                    ->badge(),
            ])
            ->actions([
                RegisterTripPaymentModalAction::tableAction(),
                Tables\Actions\Action::make('ver_viaje')
                    ->label('Ver')
                    ->icon('heroicon-o-eye')
                    ->url(fn (Trip $record): string => TripResource::getUrl('view', ['record' => $record])),
            ])
            ->headerActions([])
            ->bulkActions([]);
    }
}
