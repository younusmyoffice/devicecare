<?php

namespace App\Filament\Admin\Resources\BuybackQuestions\Pages;

use App\Filament\Admin\Resources\BuybackQuestions\BuybackQuestionResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditBuybackQuestion extends EditRecord
{
    protected static string $resource = BuybackQuestionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
