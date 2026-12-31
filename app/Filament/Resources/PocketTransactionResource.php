<?php

namespace App\Filament\Resources;

use App\Enums\PocketTransactionType;
use App\Filament\Resources\PocketTransactionResource\Actions\DepositAdminActions;
use App\Filament\Resources\PocketTransactionResource\Pages;
use App\Models\BankAccount;
use App\Models\Pocket;
use App\Models\PocketTransaction;
use App\Models\User;
use App\Services\BankAccountAccessService;
use App\Services\PocketAccessService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;

class PocketTransactionResource extends Resource
{
    protected static ?string $model = PocketTransaction::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $navigationGroup = 'Finanzas';

    protected static ?string $navigationLabel = 'Movimientos';

    protected static ?string $modelLabel = 'Movimiento';

    protected static ?string $pluralModelLabel = 'Movimientos';

    protected static ?int $navigationSort = 4;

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

        return app(PocketAccessService::class)
            ->scopeTransactionsVisibleForUser(parent::getEloquentQuery(), $user)
            ->with(['bankAccount', 'pocket', 'user']);
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Detalle del movimiento (inmutable)')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Placeholder::make('created_at')
                            ->label('Fecha y hora')
                            ->content(fn (PocketTransaction $record): string => $record->created_at?->format('d/m/Y H:i:s') ?? '—'),
                        Forms\Components\Placeholder::make('type')
                            ->label('Tipo de movimiento')
                            ->content(fn (PocketTransaction $record): string => $record->type->getLabel() ?? $record->type->value),
                        Forms\Components\Placeholder::make('bank_account')
                            ->label('Cuenta bancaria')
                            ->content(fn (PocketTransaction $record): string => "{$record->bankAccount->code} - {$record->bankAccount->name}"),
                        Forms\Components\Placeholder::make('pocket')
                            ->label('Bolsillo')
                            ->content(fn (PocketTransaction $record): string => $record->pocket->name),
                        Forms\Components\Placeholder::make('amount')
                            ->label('Monto (COP)')
                            ->content(fn (PocketTransaction $record): string => '$ ' . number_format((float) $record->amount, 2, ',', '.')),
                        Forms\Components\Placeholder::make('user')
                            ->label('Registrado por')
                            ->content(fn (PocketTransaction $record): string => $record->user->name),
                        Forms\Components\Placeholder::make('balance_before')
                            ->label('Saldo anterior')
                            ->content(fn (PocketTransaction $record): string => '$ ' . number_format((float) $record->balance_before, 2, ',', '.')),
                        Forms\Components\Placeholder::make('balance_after')
                            ->label('Nuevo saldo')
                            ->content(fn (PocketTransaction $record): string => '$ ' . number_format((float) $record->balance_after, 2, ',', '.')),
                        Forms\Components\Placeholder::make('reference')
                            ->label('Referencia')
                            ->content(fn (PocketTransaction $record): string => $record->reference ?: '—'),
                        Forms\Components\Placeholder::make('description')
                            ->label('Descripción')
                            ->content(fn (PocketTransaction $record): string => $record->description ?: '—')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->striped()
            ->columns([
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Fecha')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('bankAccount.code')
                    ->label('Cuenta')
                    ->badge()
                    ->color('primary')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('pocket.name')
                    ->label('Bolsillo')
                    ->weight('semibold')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('type')
                    ->label('Tipo')
                    ->badge()
                    ->sortable(),
                Tables\Columns\TextColumn::make('amount')
                    ->label('Monto')
                    ->money('COP', locale: 'es_CO')
                    ->weight('bold')
                    ->alignEnd()
                    ->sortable(),
                Tables\Columns\TextColumn::make('balance_after')
                    ->label('Saldo bolsillo')
                    ->money('COP', locale: 'es_CO')
                    ->alignEnd()
                    ->sortable(),
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Usuario')
                    ->toggleable(),
            ])
            ->filters([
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
                Tables\Filters\SelectFilter::make('pocket_id')
                    ->label('Bolsillo')
                    ->options(function (): array {
                        /** @var User|null $user */
                        $user = auth()->user();

                        return app(PocketAccessService::class)
                            ->scopeVisibleForUser(Pocket::query(), $user)
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all();
                    }),
                Tables\Filters\SelectFilter::make('type')
                    ->label('Tipo de movimiento')
                    ->options(PocketTransactionType::class),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()->label('Detalle'),
                Tables\Actions\Action::make('comprobante')
                    ->label('Comprobante')
                    ->icon('heroicon-o-paper-clip')
                    ->color('info')
                    ->url(fn (PocketTransaction $record): ?string => $record->attachment_path ? Storage::disk('public')->url($record->attachment_path) : null, shouldOpenInNewTab: true)
                    ->visible(fn (PocketTransaction $record): bool => filled($record->attachment_path)),
                ...DepositAdminActions::tableActions(),
            ])
            ->bulkActions([])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPocketTransactions::route('/'),
        ];
    }
}
