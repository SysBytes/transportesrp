<?php

namespace App\Filament\Resources\PocketResource\RelationManagers;

use App\Filament\Resources\PocketTransactionResource\Actions\DepositAdminActions;
use App\Models\PocketTransaction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\On;

class TransactionsRelationManager extends RelationManager
{
    protected static string $relationship = 'transactions';

    protected static bool $isLazy = false;

    protected static ?string $title = 'Extracto del Bolsillo';

    protected static ?string $modelLabel = 'Movimiento';

    protected static ?string $pluralModelLabel = 'Movimientos';

    public function isReadOnly(): bool
    {
        return false;
    }

    #[On('pocket-ledger-updated')]
    public function refreshLedger(): void {}

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('user')->orderByDesc('created_at')->orderByDesc('id'))
            ->striped()
            ->columns([
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Fecha')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('type')
                    ->label('Tipo')
                    ->badge(),
                Tables\Columns\TextColumn::make('amount')
                    ->label('Monto')
                    ->money('COP', locale: 'es_CO')
                    ->weight('bold')
                    ->alignEnd(),
                Tables\Columns\TextColumn::make('balance_before')
                    ->label('Saldo anterior')
                    ->money('COP', locale: 'es_CO')
                    ->color('gray')
                    ->alignEnd(),
                Tables\Columns\TextColumn::make('balance_after')
                    ->label('Nuevo saldo')
                    ->money('COP', locale: 'es_CO')
                    ->weight('bold')
                    ->alignEnd(),
                Tables\Columns\TextColumn::make('reference')
                    ->label('Referencia / Detalle')
                    ->placeholder('—')
                    ->description(fn (PocketTransaction $record): ?string => $record->description)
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
                    ->url(fn (PocketTransaction $record): ?string => $record->attachment_path ? Storage::disk('public')->url($record->attachment_path) : null, shouldOpenInNewTab: true)
                    ->visible(fn (PocketTransaction $record): bool => filled($record->attachment_path)),
                ...DepositAdminActions::tableActions(),
            ])
            ->headerActions([])
            ->bulkActions([]);
    }
}
