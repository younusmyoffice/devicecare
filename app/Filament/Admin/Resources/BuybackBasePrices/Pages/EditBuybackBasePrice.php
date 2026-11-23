<?php

namespace App\Filament\Admin\Resources\BuybackBasePrices\Pages;

use App\Filament\Admin\Resources\BuybackBasePrices\BuybackBasePriceResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditBuybackBasePrice extends EditRecord
{
    protected static string $resource = BuybackBasePriceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
