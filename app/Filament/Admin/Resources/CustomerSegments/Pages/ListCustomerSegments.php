<?php

namespace App\Filament\Admin\Resources\CustomerSegments\Pages;

use App\Filament\Admin\Resources\CustomerSegments\CustomerSegmentResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCustomerSegments extends ListRecords
{
    protected static string $resource = CustomerSegmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
