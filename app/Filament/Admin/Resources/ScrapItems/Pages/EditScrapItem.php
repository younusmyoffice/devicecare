<?php

namespace App\Filament\Admin\Resources\ScrapItems\Pages;

use App\Filament\Admin\Resources\ScrapItems\ScrapItemResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditScrapItem extends EditRecord
{
    protected static string $resource = ScrapItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
