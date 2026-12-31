<?php

namespace App\Filament\Resources;

use App\Enums\TripStatus;
use App\Filament\Resources\TripResource\Actions\RegisterTripPaymentModalAction;
use App\Filament\Resources\TripResource\Pages;
use App\Filament\Resources\TripResource\RelationManagers\PaymentsRelationManager;
use App\Models\Trip;
use App\Services\TripService;
use App\Support\MoneyInput;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TripResource extends Resource
{
    protected static ?string $model = Trip::class;

    protected static ?string $recordTitleAttribute = 'trip_code';

    protected static ?string $navigationIcon = 'heroicon-o-map';

    protected static ?string $navigationGroup = 'Operaciones';

    protected static ?string $navigationLabel = 'Viajes';

    protected static ?string $modelLabel = 'Viaje';

    protected static ?string $pluralModelLabel = 'Viajes';

    protected static ?int $navigationSort = 1;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['vehicle', 'client']);
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Información del viaje')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('trip_code')
                            ->label('Código del viaje')
                            ->default(fn (): string => app(TripService::class)->generateNextTripCode())
                            ->required()
                            ->maxLength(30)
                            ->unique(ignoreRecord: true)
                            ->dehydrateStateUsing(fn (string $state): string => mb_strtoupper(trim($state))),
                        Forms\Components\DatePicker::make('trip_date')
                            ->label('Fecha del viaje')
                            ->default(now())
                            ->required(),
                        Forms\Components\Select::make('vehicle_id')
                            ->label('Vehículo (Placa)')
                            ->relationship(
                                name: 'vehicle',
                                titleAttribute: 'plate',
                                modifyQueryUsing: fn (Builder $query): Builder => $query->where('is_active', true)->orderBy('plate'),
                            )
                            ->searchable()
                            ->preload()
                            ->required()
                            ->native(false),
                        Forms\Components\Select::make('client_id')
                            ->label('Cliente')
                            ->relationship(
                                name: 'client',
                                titleAttribute: 'name',
                                modifyQueryUsing: fn (Builder $query): Builder => $query->where('is_active', true)->orderBy('name'),
                            )
                            ->searchable()
                            ->preload()
                            ->required()
                            ->native(false),
                        Forms\Components\TextInput::make('origin')
                            ->label('Origen')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('destination')
                            ->label('Destino')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Textarea::make('cargo_description')
                            ->label('Descripción de la carga')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),
                Forms\Components\Section::make('Valores y estado financiero')
                    ->columns(3)
                    ->schema([
                        MoneyInput::make('freight_value', min: 0.01)
                            ->label('Valor flete acordado (pago a placa)')
                            ->required(),
                        MoneyInput::make('client_charge_value', min: 0)
                            ->label('Valor cobro al cliente (opcional)'),
                        Forms\Components\Select::make('status')
                            ->label('Estado')
                            ->options(function (?Trip $record): array {
                                if ($record && (float) $record->total_paid > 0) {
                                    return [
                                        $record->status->value => $record->status->getLabel(),
                                    ];
                                }

                                return [
                                    TripStatus::Programado->value => TripStatus::Programado->getLabel(),
                                    TripStatus::EnRuta->value => TripStatus::EnRuta->getLabel(),
                                    TripStatus::Cancelado->value => TripStatus::Cancelado->getLabel(),
                                ];
                            })
                            ->default(TripStatus::Programado->value)
                            ->required()
                            ->native(false)
                            ->disabled(fn (?Trip $record): bool => $record !== null && (float) $record->total_paid > 0),
                        Forms\Components\Placeholder::make('total_paid_display')
                            ->label('Total pagado (calculado)')
                            ->content(fn (?Trip $record): string => $record
                                ? '$ ' . number_format((float) $record->total_paid, 2, ',', '.') . ' COP'
                                : '$ 0,00 COP')
                            ->visible(fn (string $operation): bool => $operation !== 'create'),
                        Forms\Components\Placeholder::make('balance_due_display')
                            ->label('Saldo pendiente (calculado)')
                            ->content(fn (?Trip $record): string => $record
                                ? '$ ' . number_format((float) $record->balance_due, 2, ',', '.') . ' COP'
                                : '$ 0,00 COP')
                            ->visible(fn (string $operation): bool => $operation !== 'create'),
                        Forms\Components\Textarea::make('notes')
                            ->label('Notas / Observaciones')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->striped()
            ->columns([
                Tables\Columns\TextColumn::make('trip_code')
                    ->label('Código')
                    ->badge()
                    ->color('primary')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('trip_date')
                    ->label('Fecha')
                    ->date('d/m/Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('vehicle.plate')
                    ->label('Placa / Cliente')
                    ->weight('semibold')
                    ->description(fn (Trip $record): string => $record->client?->name ?? '—')
                    ->searchable(),
                Tables\Columns\TextColumn::make('origin')
                    ->label('Ruta')
                    ->formatStateUsing(fn (Trip $record): string => "{$record->origin} → {$record->destination}")
                    ->searchable(['origin', 'destination'])
                    ->wrap(),
                Tables\Columns\TextColumn::make('freight_value')
                    ->label('Flete')
                    ->money('COP', locale: 'es_CO')
                    ->alignEnd()
                    ->sortable(),
                Tables\Columns\TextColumn::make('total_paid')
                    ->label('Pagado')
                    ->money('COP', locale: 'es_CO')
                    ->alignEnd()
                    ->sortable(),
                Tables\Columns\TextColumn::make('balance_due')
                    ->label('Pendiente')
                    ->money('COP', locale: 'es_CO')
                    ->weight('bold')
                    ->color(fn (Trip $record): string => (float) $record->balance_due > 0 && $record->status !== TripStatus::Cancelado ? 'danger' : 'success')
                    ->alignEnd()
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('vehicle_id')
                    ->label('Placa')
                    ->relationship('vehicle', 'plate')
                    ->searchable()
                    ->preload(),
                Tables\Filters\SelectFilter::make('client_id')
                    ->label('Cliente')
                    ->relationship('client', 'name')
                    ->searchable()
                    ->preload(),
                Tables\Filters\SelectFilter::make('status')
                    ->label('Estado')
                    ->options(TripStatus::class),
                Tables\Filters\Filter::make('trip_date')
                    ->label('Rango de fechas')
                    ->form([
                        Forms\Components\DatePicker::make('from')->label('Desde'),
                        Forms\Components\DatePicker::make('until')->label('Hasta'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $q, $date): Builder => $q->whereDate('trip_date', '>=', $date))
                            ->when($data['until'] ?? null, fn (Builder $q, $date): Builder => $q->whereDate('trip_date', '<=', $date));
                    }),
            ])
            ->actions([
                RegisterTripPaymentModalAction::tableAction(),
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\ViewAction::make()->label('Ver detalle'),
                    Tables\Actions\EditAction::make(),
                ]),
            ])
            ->bulkActions([])
            ->defaultSort('trip_date', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            PaymentsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTrips::route('/'),
            'create' => Pages\CreateTrip::route('/create'),
            'view' => Pages\ViewTrip::route('/{record}'),
            'edit' => Pages\EditTrip::route('/{record}/edit'),
        ];
    }
}
