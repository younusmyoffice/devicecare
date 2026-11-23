<?php

namespace App\Filament\Admin\Resources\BusinessQuotes\Pages;

use App\Filament\Admin\Resources\BusinessQuotes\BusinessQuoteResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditBusinessQuote extends EditRecord
{
    protected static string $resource = BusinessQuoteResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
