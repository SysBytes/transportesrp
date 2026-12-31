<?php

namespace App\Filament\Resources\PocketResource\Pages;

use App\Filament\Resources\PocketResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListPockets extends ListRecords
{
    protected static string $resource = PocketResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
