<?php

namespace App\Filament\Admin\Resources\Pincodes\Pages;

use App\Filament\Admin\Resources\Pincodes\PincodeResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPincode extends EditRecord
{
    protected static string $resource = PincodeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
