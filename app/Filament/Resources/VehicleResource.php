<?php

namespace App\Filament\Resources;

use App\Enums\TripStatus;
use App\Enums\VehicleOwnershipType;
use App\Filament\Resources\VehicleResource\Pages;
use App\Filament\Resources\VehicleResource\RelationManagers\TripPaymentsRelationManager;
use App\Filament\Resources\VehicleResource\RelationManagers\TripsRelationManager;
use App\Models\Vehicle;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class VehicleResource extends Resource
{
    protected static ?string $model = Vehicle::class;

    protected static ?string $recordTitleAttribute = 'plate';

    protected static ?string $navigationIcon = 'heroicon-o-truck';

    protected static ?string $navigationGroup = 'Operaciones';

    protected static ?string $navigationLabel = 'Vehículos';

    protected static ?string $modelLabel = 'Vehículo';

    protected static ?string $pluralModelLabel = 'Vehículos';

    protected static ?int $navigationSort = 2;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withCount('trips')
            ->withSum(
                ['trips as total_paid_sum' => fn (Builder $query): Builder => $query->where('status', '!=', TripStatus::Cancelado->value)],
                'total_paid',
            )
            ->withSum(
                ['trips as balance_due_sum' => fn (Builder $query): Builder => $query->where('status', '!=', TripStatus::Cancelado->value)],
                'balance_due',
            );
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Datos de la placa')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('plate')
                            ->label('Placa')
                            ->placeholder('ABC123')
                            ->required()
                            ->maxLength(20)
                            ->unique(ignoreRecord: true)
                            ->dehydrateStateUsing(fn (string $state): string => mb_strtoupper(trim($state))),
                        Forms\Components\Select::make('ownership_type')
                            ->label('Tipo de vinculación')
                            ->options(VehicleOwnershipType::class)
                            ->default(VehicleOwnershipType::Tercero->value)
                            ->required()
                            ->native(false),
                        Forms\Components\TextInput::make('brand')
                            ->label('Marca')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('model')
                            ->label('Modelo / Año')
                            ->maxLength(255),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Vehículo activo')
                            ->default(true)
                            ->columnSpanFull(),
                    ]),
                Forms\Components\Section::make('Conductor y propietario')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('driver_name')
                            ->label('Nombre del conductor')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('driver_document')
                            ->label('Documento del conductor')
                            ->maxLength(50),
                        Forms\Components\TextInput::make('driver_phone')
                            ->label('Teléfono del conductor')
                            ->tel()
                            ->maxLength(50),
                        Forms\Components\TextInput::make('owner_name')
                            ->label('Nombre del propietario')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('owner_phone')
                            ->label('Teléfono del propietario')
                            ->tel()
                            ->maxLength(50),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->striped()
            ->columns([
                Tables\Columns\TextColumn::make('plate')
                    ->label('Placa')
                    ->badge()
                    ->color('primary')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('ownership_type')
                    ->label('Tipo')
                    ->badge()
                    ->sortable(),
                Tables\Columns\TextColumn::make('driver_name')
                    ->label('Conductor / Vehículo')
                    ->placeholder('Sin asignar')
                    ->description(function (Vehicle $record): ?string {
                        $parts = array_filter([
                            trim(($record->brand ?? '') . ' ' . ($record->model ?? '')),
                            $record->driver_phone,
                        ]);

                        return count($parts) ? implode(' · ', $parts) : null;
                    })
                    ->searchable(['driver_name', 'owner_name', 'brand', 'model']),
                Tables\Columns\TextColumn::make('trips_count')
                    ->label('Viajes')
                    ->badge()
                    ->color('gray')
                    ->alignCenter()
                    ->sortable(),
                Tables\Columns\TextColumn::make('total_paid_sum')
                    ->label('Total Pagado')
                    ->money('COP', locale: 'es_CO')
                    ->default(0)
                    ->alignEnd()
                    ->sortable(),
                Tables\Columns\TextColumn::make('balance_due_sum')
                    ->label('Saldo Pendiente')
                    ->money('COP', locale: 'es_CO')
                    ->default(0)
                    ->weight('bold')
                    ->color(fn (Vehicle $record): string => (float) ($record->balance_due_sum ?? 0) > 0 ? 'danger' : 'success')
                    ->alignEnd()
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Activo')
                    ->boolean()
                    ->alignCenter()
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('ownership_type')
                    ->label('Tipo de vinculación')
                    ->options(VehicleOwnershipType::class),
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Activo'),
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\ViewAction::make()->label('Ver historial'),
                    Tables\Actions\EditAction::make(),
                ]),
            ])
            ->bulkActions([])
            ->defaultSort('plate');
    }

    public static function getRelations(): array
    {
        return [
            TripsRelationManager::class,
            TripPaymentsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListVehicles::route('/'),
            'create' => Pages\CreateVehicle::route('/create'),
            'view' => Pages\ViewVehicle::route('/{record}'),
            'edit' => Pages\EditVehicle::route('/{record}/edit'),
        ];
    }
}
