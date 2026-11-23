<?php

namespace App\Filament\Admin\Resources\ScrapPickups\Pages;

use App\Filament\Admin\Resources\ScrapPickups\ScrapPickupResource;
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
