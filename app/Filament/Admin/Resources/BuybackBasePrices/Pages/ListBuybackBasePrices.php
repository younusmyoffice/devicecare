<?php

namespace App\Filament\Admin\Resources\BuybackBasePrices\Pages;

use App\Filament\Admin\Resources\BuybackBasePrices\BuybackBasePriceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListBuybackBasePrices extends ListRecords
{
    protected static string $resource = BuybackBasePriceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
