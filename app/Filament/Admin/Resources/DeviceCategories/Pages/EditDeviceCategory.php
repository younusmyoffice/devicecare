<?php

namespace App\Filament\Admin\Resources\DeviceCategories\Pages;

use App\Filament\Admin\Resources\DeviceCategories\DeviceCategoryResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditDeviceCategory extends EditRecord
{
    protected static string $resource = DeviceCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
