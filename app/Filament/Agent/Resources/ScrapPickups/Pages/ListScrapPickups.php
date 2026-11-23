<?php

namespace App\Filament\Agent\Resources\ScrapPickups\Pages;

use App\Filament\Agent\Resources\ScrapPickups\ScrapPickupResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListScrapPickups extends ListRecords
{
    protected static string $resource = ScrapPickupResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
