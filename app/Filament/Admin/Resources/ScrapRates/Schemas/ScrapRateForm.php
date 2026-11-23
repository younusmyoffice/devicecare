<?php

namespace App\Filament\Admin\Resources\ScrapRates\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ScrapRateForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('scrap_item_id')
                    ->relationship('scrapItem', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('city_id')
                    ->relationship('city', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                TextInput::make('rate')
                    ->required()
                    ->numeric(),
                DatePicker::make('effective_from')
                    ->required(),
            ]);
    }
}
