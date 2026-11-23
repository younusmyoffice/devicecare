<?php

namespace App\Filament\Admin\Resources\ScrapItems\Pages;

use App\Filament\Admin\Resources\ScrapItems\ScrapItemResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListScrapItems extends ListRecords
{
    protected static string $resource = ScrapItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
