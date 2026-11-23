<?php

namespace App\Filament\Admin\Resources\ServicePrices\Pages;

use App\Filament\Admin\Resources\ServicePrices\ServicePriceResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditServicePrice extends EditRecord
{
    protected static string $resource = ServicePriceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
