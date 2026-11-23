<?php

namespace App\Filament\Admin\Resources\BuybackRequests\Pages;

use App\Filament\Admin\Resources\BuybackRequests\BuybackRequestResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListBuybackRequests extends ListRecords
{
    protected static string $resource = BuybackRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
