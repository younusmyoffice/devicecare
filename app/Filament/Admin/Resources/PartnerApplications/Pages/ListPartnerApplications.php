<?php

namespace App\Filament\Admin\Resources\PartnerApplications\Pages;

use App\Filament\Admin\Resources\PartnerApplications\PartnerApplicationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPartnerApplications extends ListRecords
{
    protected static string $resource = PartnerApplicationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
