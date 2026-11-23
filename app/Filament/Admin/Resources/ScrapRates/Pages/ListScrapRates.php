<?php

namespace App\Filament\Admin\Resources\ScrapRates\Pages;

use App\Filament\Admin\Resources\ScrapRates\ScrapRateResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListScrapRates extends ListRecords
{
    protected static string $resource = ScrapRateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
