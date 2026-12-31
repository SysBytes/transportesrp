<?php

namespace App\Filament\Resources\TripResource\Pages;

use App\Exceptions\InvalidTripOperationException;
use App\Filament\Resources\TripResource;
use App\Models\User;
use App\Services\TripService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateTrip extends CreateRecord
{
    protected static string $resource = TripResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        /** @var User|null $actor */
        $actor = auth()->user();

        try {
            return app(TripService::class)->prepareNewTripData($data, $actor);
        } catch (InvalidTripOperationException $e) {
            Notification::make()
                ->danger()
                ->title('No se pudo crear el viaje')
                ->body($e->getMessage())
                ->send();

            $this->halt();

            return $data;
        }
    }
}
