<?php

namespace App\Filament\Admin\Resources\WarrantyClaims\Pages;

use App\Filament\Admin\Resources\WarrantyClaims\WarrantyClaimResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditWarrantyClaim extends EditRecord
{
    protected static string $resource = WarrantyClaimResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
