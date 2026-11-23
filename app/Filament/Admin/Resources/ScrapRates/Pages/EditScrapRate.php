<?php

namespace App\Filament\Admin\Resources\ScrapRates\Pages;

use App\Filament\Admin\Resources\ScrapRates\ScrapRateResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditScrapRate extends EditRecord
{
    protected static string $resource = ScrapRateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
