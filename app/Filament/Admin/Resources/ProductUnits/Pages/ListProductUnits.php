<?php

namespace App\Filament\Admin\Resources\ProductUnits\Pages;

use App\Filament\Admin\Resources\ProductUnits\ProductUnitResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListProductUnits extends ListRecords
{
    protected static string $resource = ProductUnitResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
