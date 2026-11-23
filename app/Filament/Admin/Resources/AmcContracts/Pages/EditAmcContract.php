<?php

namespace App\Filament\Admin\Resources\AmcContracts\Pages;

use App\Filament\Admin\Resources\AmcContracts\AmcContractResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditAmcContract extends EditRecord
{
    protected static string $resource = AmcContractResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
