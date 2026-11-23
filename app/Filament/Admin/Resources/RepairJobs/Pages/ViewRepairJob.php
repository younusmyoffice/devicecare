<?php

namespace App\Filament\Admin\Resources\RepairJobs\Pages;

use App\Filament\Admin\Resources\RepairJobs\RepairJobResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewRepairJob extends ViewRecord
{
    protected static string $resource = RepairJobResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
