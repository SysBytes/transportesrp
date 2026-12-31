<?php

namespace App\Filament\Resources\PocketResource\Pages;

use App\Exceptions\InvalidLedgerOperationException;
use App\Filament\Resources\PocketResource;
use App\Filament\Resources\PocketResource\Actions\PocketLedgerActions;
use App\Models\Pocket;
use App\Models\User;
use App\Services\PocketService;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Livewire\Attributes\On;

class EditPocket extends EditRecord
{
    protected static string $resource = PocketResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ...PocketLedgerActions::headerActions(),
            Actions\ViewAction::make()->label('Ver extracto'),
            Actions\DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        /** @var Pocket $pocket */
        $pocket = $this->getRecord();

        /** @var User|null $actor */
        $actor = auth()->user();

        try {
            return app(PocketService::class)->prepareForUpdate($pocket, $data, $actor);
        } catch (InvalidLedgerOperationException $e) {
            Notification::make()
                ->danger()
                ->title('Operación no permitida')
                ->body($e->getMessage())
                ->send();

            $this->halt();

            return $data;
        }
    }

    #[On('pocket-ledger-updated')]
    public function refreshPocket(): void
    {
        $this->record->refresh();
    }
}
