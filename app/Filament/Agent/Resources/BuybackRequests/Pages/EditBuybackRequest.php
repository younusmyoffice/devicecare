<?php

namespace App\Filament\Agent\Resources\BuybackRequests\Pages;

use App\Filament\Agent\Resources\BuybackRequests\BuybackRequestResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditBuybackRequest extends EditRecord
{
    protected static string $resource = BuybackRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
