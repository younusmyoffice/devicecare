<?php

namespace App\Filament\Admin\Resources\BuybackBasePrices\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class BuybackBasePriceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('device_model_id')
                    ->relationship('deviceModel', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                TextInput::make('variant')
                    ->required()
                    ->default('default'),
                TextInput::make('base_price')
                    ->required()
                    ->numeric()
                    ->prefix('₹'),
                TextInput::make('floor_price')
                    ->required()
                    ->numeric()
                    ->default(0)
                    ->prefix('₹'),
                Toggle::make('is_active')
                    ->required(),
            ]);
    }
}
