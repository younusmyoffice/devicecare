<?php

namespace App\Filament\Technician\Resources\RepairJobs\Pages;

use App\Filament\Technician\Resources\RepairJobs\RepairJobResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListRepairJobs extends ListRecords
{
    protected static string $resource = RepairJobResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
