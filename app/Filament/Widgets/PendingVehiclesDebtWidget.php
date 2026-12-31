<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\TripResource;
use App\Filament\Resources\VehicleResource;
use App\Models\Vehicle;
use App\Services\DashboardMetricsService;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class PendingVehiclesDebtWidget extends BaseWidget
{
    protected static ?int $sort = 4;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Placas con Saldo Pendiente por Pagar';

    public function table(Table $table): Table
    {
        return $table
            ->query(app(DashboardMetricsService::class)->getPendingVehiclesDebtQuery())
            ->striped()
            ->paginated([5, 10])
            ->defaultPaginationPageOption(5)
            ->emptyStateHeading('Sin saldos pendientes por pagar a placas')
            ->emptyStateDescription('Todos los viajes activos y registrados están liquidados o sin saldo pendiente.')
            ->emptyStateIcon('heroicon-o-check-circle')
            ->columns([
                Tables\Columns\TextColumn::make('plate')
                    ->label('Placa')
                    ->badge()
                    ->color('primary')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('driver_name')
                    ->label('Conductor / Vinculación')
                    ->placeholder('Sin conductor asignado')
                    ->description(fn (Vehicle $record): string => $record->ownership_type?->getLabel() ?? '—'),
                Tables\Columns\TextColumn::make('open_trips_count')
                    ->label('Viajes Abiertos')
                    ->badge()
                    ->color('warning')
                    ->alignCenter()
                    ->sortable(),
                Tables\Columns\TextColumn::make('total_paid_sum')
                    ->label('Total Pagado')
                    ->money('COP', locale: 'es_CO')
                    ->default(0)
                    ->alignEnd()
                    ->sortable(),
                Tables\Columns\TextColumn::make('pending_balance_due')
                    ->label('Saldo por Pagar')
                    ->money('COP', locale: 'es_CO')
                    ->weight('bold')
                    ->color('danger')
                    ->alignEnd()
                    ->sortable(),
            ])
            ->actions([
                Tables\Actions\Action::make('ver_placa')
                    ->label('Ver placa')
                    ->icon('heroicon-o-truck')
                    ->color('primary')
                    ->url(fn (Vehicle $record): string => VehicleResource::getUrl('view', ['record' => $record])),
                Tables\Actions\Action::make('ver_viajes')
                    ->label('Ver viajes')
                    ->icon('heroicon-o-map')
                    ->color('gray')
                    ->url(fn (Vehicle $record): string => TripResource::getUrl('index', [
                        'tableFilters' => [
                            'vehicle_id' => ['value' => $record->getKey()],
                        ],
                    ])),
            ]);
    }
}
