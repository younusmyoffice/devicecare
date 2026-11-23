<?php

namespace App\Filament\Admin\Resources\BuybackQuestionOptions\Pages;

use App\Filament\Admin\Resources\BuybackQuestionOptions\BuybackQuestionOptionResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditBuybackQuestionOption extends EditRecord
{
    protected static string $resource = BuybackQuestionOptionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
