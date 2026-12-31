<?php

namespace App\Filament\Resources;

use App\Enums\BankAccountType;
use App\Filament\Resources\BankAccountResource\Pages;
use App\Models\BankAccount;
use App\Models\User;
use App\Services\BankAccountAccessService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class BankAccountResource extends Resource
{
    protected static ?string $model = BankAccount::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $navigationIcon = 'heroicon-o-building-library';

    protected static ?string $navigationGroup = 'Finanzas';

    protected static ?string $navigationLabel = 'Cuentas Bancarias';

    protected static ?string $modelLabel = 'Cuenta Bancaria';

    protected static ?string $pluralModelLabel = 'Cuentas Bancarias';

    protected static ?int $navigationSort = 1;

    public static function getGloballySearchableAttributes(): array
    {
        return ['code', 'name', 'bank_name', 'account_number'];
    }

    public static function getEloquentQuery(): Builder
    {
        /** @var User|null $user */
        $user = auth()->user();

        return app(BankAccountAccessService::class)
            ->scopeVisibleForUser(parent::getEloquentQuery(), $user);
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Información de la cuenta')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('code')
                            ->label('Código')
                            ->placeholder('CTA1')
                            ->required()
                            ->maxLength(20)
                            ->unique(ignoreRecord: true),
                        Forms\Components\TextInput::make('name')
                            ->label('Nombre descriptivo')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('bank_name')
                            ->label('Banco')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('account_number')
                            ->label('Número de cuenta')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Select::make('account_type')
                            ->label('Tipo de cuenta')
                            ->options(BankAccountType::class)
                            ->required()
                            ->native(false),
                        Forms\Components\TextInput::make('current_balance')
                            ->label('Saldo actual')
                            ->numeric()
                            ->prefix('$')
                            ->default(0)
                            ->disabled()
                            ->dehydrated(false)
                            ->helperText('Calculado automáticamente a partir de los bolsillos de la cuenta.'),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Cuenta activa')
                            ->default(true)
                            ->columnSpanFull(),
                    ]),
                Forms\Components\Section::make('Acceso de usuarios')
                    ->visible(fn (): bool => (bool) auth()->user()?->isAdmin())
                    ->schema([
                        Forms\Components\Select::make('users')
                            ->label('Usuarios con acceso')
                            ->relationship('users', 'name')
                            ->multiple()
                            ->preload()
                            ->searchable(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->striped()
            ->columns([
                Tables\Columns\TextColumn::make('code')
                    ->label('Código')
                    ->badge()
                    ->color('primary')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('name')
                    ->label('Cuenta / Banco')
                    ->weight('semibold')
                    ->description(fn (BankAccount $record): string => "{$record->bank_name} · {$record->account_number}")
                    ->searchable(['name', 'bank_name', 'account_number'])
                    ->sortable(),
                Tables\Columns\TextColumn::make('account_type')
                    ->label('Tipo')
                    ->badge()
                    ->color('info')
                    ->sortable(),
                Tables\Columns\TextColumn::make('current_balance')
                    ->label('Saldo')
                    ->money('COP', locale: 'es_CO')
                    ->weight('bold')
                    ->alignEnd()
                    ->sortable(),
                Tables\Columns\TextColumn::make('pockets_count')
                    ->label('Bolsillos')
                    ->counts('pockets')
                    ->badge()
                    ->color('gray')
                    ->alignCenter()
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Activa')
                    ->boolean()
                    ->alignCenter()
                    ->sortable(),
                Tables\Columns\TextColumn::make('users_count')
                    ->label('Usuarios')
                    ->counts('users')
                    ->alignCenter()
                    ->visible(fn (): bool => (bool) auth()->user()?->isAdmin())
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('account_type')
                    ->label('Tipo de cuenta')
                    ->options(BankAccountType::class),
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Activa'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('code');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBankAccounts::route('/'),
            'create' => Pages\CreateBankAccount::route('/create'),
            'edit' => Pages\EditBankAccount::route('/{record}/edit'),
        ];
    }
}
