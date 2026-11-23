<?php

namespace App\Filament\Agent\Resources\ScrapPickups\Pages;

use App\Filament\Agent\Resources\ScrapPickups\ScrapPickupResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditScrapPickup extends EditRecord
{
    protected static string $resource = ScrapPickupResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
