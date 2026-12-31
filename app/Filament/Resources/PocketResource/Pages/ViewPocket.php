<?php

namespace App\Filament\Resources\PocketResource\Pages;

use App\Filament\Resources\PocketResource;
use App\Filament\Resources\PocketResource\Actions\PocketLedgerActions;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;
use Livewire\Attributes\On;

class ViewPocket extends ViewRecord
{
    protected static string $resource = PocketResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ...PocketLedgerActions::headerActions(),
            Actions\EditAction::make(),
        ];
    }

    #[On('pocket-ledger-updated')]
    public function refreshPocket(): void
    {
        $this->record->refresh();
        $this->fillForm();
    }
}
