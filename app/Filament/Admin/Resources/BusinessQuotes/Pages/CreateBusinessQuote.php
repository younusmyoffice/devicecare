<?php

namespace App\Filament\Admin\Resources\BusinessQuotes\Pages;

use App\Filament\Admin\Resources\BusinessQuotes\BusinessQuoteResource;
use Filament\Resources\Pages\CreateRecord;

class CreateBusinessQuote extends CreateRecord
{
    protected static string $resource = BusinessQuoteResource::class;
}
