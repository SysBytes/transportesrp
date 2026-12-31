<?php

namespace App\Filament\Resources\TripResource\Pages;

use App\Filament\Resources\TripResource;
use App\Filament\Resources\TripResource\Actions\RegisterTripPaymentModalAction;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;
use Livewire\Attributes\On;

class ViewTrip extends ViewRecord
{
    protected static string $resource = TripResource::class;

    protected function getHeaderActions(): array
    {
        return [
            RegisterTripPaymentModalAction::headerAction(),
            Actions\EditAction::make(),
        ];
    }

    #[On('trip-payments-updated')]
    public function refreshTrip(): void
    {
        $this->record->refresh();
        $this->fillForm();
    }
}
