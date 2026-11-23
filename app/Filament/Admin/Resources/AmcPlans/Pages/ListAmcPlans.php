<?php

namespace App\Filament\Admin\Resources\AmcPlans\Pages;

use App\Filament\Admin\Resources\AmcPlans\AmcPlanResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAmcPlans extends ListRecords
{
    protected static string $resource = AmcPlanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
