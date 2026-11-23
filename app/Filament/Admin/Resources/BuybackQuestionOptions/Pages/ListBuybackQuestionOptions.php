<?php

namespace App\Filament\Admin\Resources\BuybackQuestionOptions\Pages;

use App\Filament\Admin\Resources\BuybackQuestionOptions\BuybackQuestionOptionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListBuybackQuestionOptions extends ListRecords
{
    protected static string $resource = BuybackQuestionOptionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
