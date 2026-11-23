<?php

namespace App\Filament\Admin\Resources\Pincodes\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class PincodeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('city_id')
                    ->relationship('city', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('area_id')
                    ->relationship('area', 'name')
                    ->searchable()
                    ->preload()
                    ->default(null),
                TextInput::make('pincode')
                    ->required(),
                Toggle::make('repair_doorstep')
                    ->required(),
                Toggle::make('pickup_drop')
                    ->required(),
                Toggle::make('scrap_pickup')
                    ->required(),
                Toggle::make('buyback')
                    ->required(),
                Toggle::make('delivery')
                    ->required(),
                Toggle::make('is_active')
                    ->required(),
            ]);
    }
}
