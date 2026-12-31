<?php

namespace App\Filament\Resources\TripResource\Pages;

use App\Exceptions\InvalidTripOperationException;
use App\Filament\Resources\TripResource;
use App\Filament\Resources\TripResource\Actions\RegisterTripPaymentModalAction;
use App\Models\Trip;
use App\Services\TripService;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Livewire\Attributes\On;

class EditTrip extends EditRecord
{
    protected static string $resource = TripResource::class;

    protected function getHeaderActions(): array
    {
        return [
            RegisterTripPaymentModalAction::headerAction(),
            Actions\ViewAction::make()->label('Ver detalle'),
            Actions\DeleteAction::make(),
        ];
    }

    #[On('trip-payments-updated')]
    public function refreshTrip(): void
    {
        $this->record->refresh();
        $this->fillForm();
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        /** @var Trip $trip */
        $trip = $this->getRecord();

        try {
            return app(TripService::class)->syncTripFinancialsBeforeUpdate($trip, $data);
        } catch (InvalidTripOperationException $e) {
            Notification::make()
                ->danger()
                ->title('No se pudo actualizar el viaje')
                ->body($e->getMessage())
                ->send();

            $this->halt();

            return $data;
        }
    }
}
