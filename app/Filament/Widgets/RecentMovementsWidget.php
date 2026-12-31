<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\PocketTransactionResource;
use App\Models\User;
use App\Services\DashboardMetricsService;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class RecentMovementsWidget extends BaseWidget
{
    protected static ?int $sort = 5;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Últimos 10 Movimientos Contables';

    public function table(Table $table): Table
    {
        /** @var User|null $user */
        $user = auth()->user();

        return $table
            ->query(app(DashboardMetricsService::class)->getRecentMovementsQuery($user, 10))
            ->striped()
            ->paginated(false)
            ->emptyStateHeading('Aún no hay movimientos registrados')
            ->emptyStateDescription('Los depósitos, retiros, transferencias y pagos a placas aparecerán aquí.')
            ->emptyStateIcon('heroicon-o-clipboard-document-list')
            ->headerActions([
                Tables\Actions\Action::make('ver_todos')
                    ->label('Ver todos')
                    ->icon('heroicon-m-arrow-right')
                    ->iconPosition('after')
                    ->color('primary')
                    ->url(PocketTransactionResource::getUrl('index')),
            ])
            ->columns([
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Fecha')
                    ->dateTime('d/m/Y H:i'),
                Tables\Columns\TextColumn::make('bankAccount.code')
                    ->label('Cuenta')
                    ->badge()
                    ->color('primary'),
                Tables\Columns\TextColumn::make('pocket.name')
                    ->label('Bolsillo')
                    ->weight('semibold'),
                Tables\Columns\TextColumn::make('type')
                    ->label('Tipo')
                    ->badge(),
                Tables\Columns\TextColumn::make('amount')
                    ->label('Monto')
                    ->money('COP', locale: 'es_CO')
                    ->weight('bold')
                    ->alignEnd(),
                Tables\Columns\TextColumn::make('balance_after')
                    ->label('Saldo bolsillo')
                    ->money('COP', locale: 'es_CO')
                    ->alignEnd(),
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Usuario')
                    ->toggleable(),
            ]);
    }
}
