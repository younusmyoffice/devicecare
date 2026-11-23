<?php

namespace App\Filament\Admin\Resources\InventoryUnits\Pages;

use App\Filament\Admin\Resources\InventoryUnits\InventoryUnitResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditInventoryUnit extends EditRecord
{
    protected static string $resource = InventoryUnitResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
