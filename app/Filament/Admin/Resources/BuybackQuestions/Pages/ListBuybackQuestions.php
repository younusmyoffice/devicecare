<?php

namespace App\Filament\Admin\Resources\BuybackQuestions\Pages;

use App\Filament\Admin\Resources\BuybackQuestions\BuybackQuestionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListBuybackQuestions extends ListRecords
{
    protected static string $resource = BuybackQuestionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
