<?php

namespace App\Filament\Admin\Resources\AmcPlans\Pages;

use App\Filament\Admin\Resources\AmcPlans\AmcPlanResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditAmcPlan extends EditRecord
{
    protected static string $resource = AmcPlanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
