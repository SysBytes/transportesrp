<?php

namespace App\Filament\Resources\PocketResource\Pages;

use App\Exceptions\InvalidLedgerOperationException;
use App\Filament\Resources\PocketResource;
use App\Models\User;
use App\Services\PocketService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreatePocket extends CreateRecord
{
    protected static string $resource = PocketResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        /** @var User|null $actor */
        $actor = auth()->user();

        try {
            return app(PocketService::class)->prepareForCreate($data, $actor);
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
}
