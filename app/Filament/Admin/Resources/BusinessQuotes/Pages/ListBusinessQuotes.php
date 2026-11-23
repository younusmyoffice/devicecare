<?php

namespace App\Filament\Admin\Resources\BusinessQuotes\Pages;

use App\Filament\Admin\Resources\BusinessQuotes\BusinessQuoteResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListBusinessQuotes extends ListRecords
{
    protected static string $resource = BusinessQuoteResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
