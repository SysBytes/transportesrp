<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PocketResource\Actions\PocketLedgerActions;
use App\Filament\Resources\PocketResource\Pages;
use App\Filament\Resources\PocketResource\RelationManagers\TransactionsRelationManager;
use App\Models\BankAccount;
use App\Models\Pocket;
use App\Models\User;
use App\Services\BankAccountAccessService;
use App\Services\PocketAccessService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Unique;

class PocketResource extends Resource
{
    protected static ?string $model = Pocket::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $navigationIcon = 'heroicon-o-wallet';

    protected static ?string $navigationGroup = 'Finanzas';

    protected static ?string $navigationLabel = 'Bolsillos';

    protected static ?string $modelLabel = 'Bolsillo';

    protected static ?string $pluralModelLabel = 'Bolsillos';

    protected static ?int $navigationSort = 2;

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'bankAccount.code', 'bankAccount.name', 'client.name'];
    }

    public static function getEloquentQuery(): Builder
    {
        /** @var User|null $user */
        $user = auth()->user();

        return app(PocketAccessService::class)
            ->scopeVisibleForUser(parent::getEloquentQuery(), $user)
            ->with(['bankAccount', 'client']);
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Configuración del bolsillo')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('bank_account_id')
                            ->label('Cuenta bancaria')
                            ->options(function (): array {
                                /** @var User|null $user */
                                $user = auth()->user();

                                return app(BankAccountAccessService::class)
                                    ->scopeVisibleForUser(BankAccount::query(), $user)
                                    ->where('is_active', true)
                                    ->orderBy('code')
                                    ->get()
                                    ->mapWithKeys(fn (BankAccount $account): array => [
                                        $account->getKey() => "{$account->code} - {$account->name}",
                                    ])
                                    ->all();
                            })
                            ->required()
                            ->searchable()
                            ->native(false)
                            ->live()
                            ->disabled(fn (string $operation): bool => $operation === 'edit'),
                        Forms\Components\Toggle::make('is_company_profit')
                            ->label('Bolsillo de utilidad / empresa')
                            ->helperText('Actívalo si este bolsillo corresponde a utilidades o fondos propios.')
                            ->live()
                            ->default(false),
                        Forms\Components\Select::make('client_id')
                            ->label('Cliente asociado')
                            ->relationship('client', 'name')
                            ->searchable()
                            ->preload()
                            ->nullable()
                            ->native(false)
                            ->unique(
                                table: 'pockets',
                                column: 'client_id',
                                ignoreRecord: true,
                                modifyRuleUsing: fn (Unique $rule, Get $get): Unique => $rule->where(
                                    'bank_account_id',
                                    $get('bank_account_id'),
                                ),
                            )
                            ->validationMessages([
                                'unique' => 'Este cliente ya tiene un bolsillo asignado en la cuenta bancaria seleccionada.',
                            ]),
                        Forms\Components\TextInput::make('name')
                            ->label('Nombre del bolsillo')
                            ->placeholder('Ej. Anticipos Cliente A')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Bolsillo activo')
                            ->default(true),
                        Forms\Components\Placeholder::make('balance_display')
                            ->label('Saldo actual (solo lectura)')
                            ->content(fn (?Pocket $record): string => $record
                                ? '$ ' . number_format((float) $record->balance, 2, ',', '.') . ' COP'
                                : '$ 0,00 COP')
                            ->visible(fn (string $operation): bool => $operation !== 'create'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->striped()
            ->columns([
                Tables\Columns\TextColumn::make('bankAccount.code')
                    ->label('Cuenta')
                    ->badge()
                    ->color('primary')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('name')
                    ->label('Bolsillo')
                    ->weight('semibold')
                    ->description(function (Pocket $record): string {
                        if ($record->client) {
                            return "Cliente: {$record->client->name}";
                        }

                        return $record->is_company_profit
                            ? 'Utilidad / Propio de la empresa'
                            : 'Fondo general sin cliente';
                    })
                    ->searchable(['name'])
                    ->sortable(),
                Tables\Columns\TextColumn::make('balance')
                    ->label('Saldo')
                    ->money('COP', locale: 'es_CO')
                    ->weight('bold')
                    ->alignEnd()
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Activo')
                    ->boolean()
                    ->alignCenter()
                    ->sortable(),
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
                Tables\Filters\TernaryFilter::make('is_company_profit')
                    ->label('Utilidad empresa'),
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Activo'),
            ])
            ->actions([
                ...PocketLedgerActions::tableActions(),
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\ViewAction::make()->label('Ver extracto'),
                    Tables\Actions\EditAction::make(),
                ]),
            ])
            ->bulkActions([])
            ->defaultSort('name');
    }

    public static function getRelations(): array
    {
        return [
            TransactionsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPockets::route('/'),
            'create' => Pages\CreatePocket::route('/create'),
            'view' => Pages\ViewPocket::route('/{record}'),
            'edit' => Pages\EditPocket::route('/{record}/edit'),
        ];
    }
}
