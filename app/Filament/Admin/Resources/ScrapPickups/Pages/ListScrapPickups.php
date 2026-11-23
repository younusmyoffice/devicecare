<?php

namespace App\Filament\Admin\Resources\ScrapPickups\Pages;

use App\Filament\Admin\Resources\ScrapPickups\ScrapPickupResource;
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
