<?php

namespace App\Filament\Resources;

use App\Enums\ContactInquiryStatus;
use App\Filament\Resources\ContactInquiryResource\Pages;
use App\Models\ContactInquiry;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;

class ContactInquiryResource extends Resource
{
    protected static ?string $model = ContactInquiry::class;

    protected static ?string $navigationIcon = 'heroicon-o-inbox-arrow-down';

    protected static ?string $navigationGroup = 'Operaciones';

    protected static ?string $navigationLabel = 'Cotizaciones Web';

    protected static ?string $modelLabel = 'Cotización';

    protected static ?string $pluralModelLabel = 'Cotizaciones Web';

    protected static ?int $navigationSort = 4;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $count = ContactInquiry::query()
            ->where('status', ContactInquiryStatus::Nuevo->value)
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Solicitud recibida desde el sitio web')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('full_name')
                            ->label('Nombre completo')
                            ->disabled()
                            ->dehydrated(false),
                        Forms\Components\TextInput::make('company_name')
                            ->label('Empresa')
                            ->placeholder('—')
                            ->disabled()
                            ->dehydrated(false),
                        Forms\Components\TextInput::make('phone')
                            ->label('Teléfono / WhatsApp')
                            ->disabled()
                            ->dehydrated(false),
                        Forms\Components\TextInput::make('email')
                            ->label('Correo electrónico')
                            ->disabled()
                            ->dehydrated(false),
                        Forms\Components\TextInput::make('origin_city')
                            ->label('Ciudad de origen')
                            ->placeholder('—')
                            ->disabled()
                            ->dehydrated(false),
                        Forms\Components\TextInput::make('destination_city')
                            ->label('Ciudad de destino')
                            ->placeholder('—')
                            ->disabled()
                            ->dehydrated(false),
                        Forms\Components\TextInput::make('cargo_type')
                            ->label('Tipo de carga')
                            ->placeholder('—')
                            ->disabled()
                            ->dehydrated(false)
                            ->columnSpanFull(),
                        Forms\Components\Textarea::make('message')
                            ->label('Mensaje del cliente')
                            ->rows(4)
                            ->disabled()
                            ->dehydrated(false)
                            ->columnSpanFull(),
                    ]),
                Forms\Components\Section::make('Seguimiento comercial')
                    ->columns(1)
                    ->schema([
                        Forms\Components\Select::make('status')
                            ->label('Estado')
                            ->options(ContactInquiryStatus::class)
                            ->required()
                            ->native(false),
                        Forms\Components\Textarea::make('internal_notes')
                            ->label('Notas internas')
                            ->rows(3)
                            ->placeholder('Registra el seguimiento comercial, tarifa cotizada o acuerdo con el cliente...'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->striped()
            ->columns([
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Recibida')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('full_name')
                    ->label('Contacto / Empresa')
                    ->weight('semibold')
                    ->description(fn (ContactInquiry $record): ?string => $record->company_name)
                    ->searchable(['full_name', 'company_name'])
                    ->sortable(),
                Tables\Columns\TextColumn::make('phone')
                    ->label('Teléfono / Correo')
                    ->description(fn (ContactInquiry $record): string => $record->email)
                    ->searchable(['phone', 'email']),
                Tables\Columns\TextColumn::make('origin_city')
                    ->label('Ruta / Carga')
                    ->formatStateUsing(function (ContactInquiry $record): string {
                        if ($record->origin_city || $record->destination_city) {
                            return ($record->origin_city ?: '—') . ' → ' . ($record->destination_city ?: '—');
                        }

                        return 'Sin ruta especificada';
                    })
                    ->description(fn (ContactInquiry $record): ?string => $record->cargo_type)
                    ->searchable(['origin_city', 'destination_city', 'cargo_type']),
                Tables\Columns\TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Estado')
                    ->options(ContactInquiryStatus::class),
            ])
            ->actions([
                Tables\Actions\Action::make('gestionar')
                    ->label('Actualizar')
                    ->icon('heroicon-o-pencil-square')
                    ->color('warning')
                    ->visible(function (ContactInquiry $record): bool {
                        /** @var User|null $user */
                        $user = auth()->user();

                        return (bool) $user?->can('update', $record);
                    })
                    ->fillForm(fn (ContactInquiry $record): array => [
                        'status' => $record->status->value,
                        'internal_notes' => $record->internal_notes,
                    ])
                    ->form([
                        Forms\Components\Select::make('status')
                            ->label('Estado')
                            ->options(ContactInquiryStatus::class)
                            ->required()
                            ->native(false),
                        Forms\Components\Textarea::make('internal_notes')
                            ->label('Notas internas')
                            ->rows(3),
                    ])
                    ->action(function (array $data, ContactInquiry $record): void {
                        Gate::authorize('update', $record);

                        $record->update([
                            'status' => $data['status'],
                            'internal_notes' => $data['internal_notes'] ?? null,
                        ]);

                        Notification::make()
                            ->success()
                            ->title('Cotización actualizada')
                            ->body('Se guardó el estado y las notas internas.')
                            ->send();
                    }),
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\ViewAction::make()->label('Ver detalle'),
                    Tables\Actions\EditAction::make(),
                ]),
            ])
            ->bulkActions([])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListContactInquiries::route('/'),
            'view' => Pages\ViewContactInquiry::route('/{record}'),
            'edit' => Pages\EditContactInquiry::route('/{record}/edit'),
        ];
    }
}
