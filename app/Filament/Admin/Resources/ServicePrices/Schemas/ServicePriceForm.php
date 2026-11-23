<?php

namespace App\Filament\Admin\Resources\ServicePrices\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ServicePriceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('service_id')
                    ->relationship('service', 'name')
                    ->required(),
                Select::make('device_model_id')
                    ->relationship('deviceModel', 'name')
                    ->default(null),
                Select::make('city_id')
                    ->relationship('city', 'name')
                    ->default(null),
                TextInput::make('min_price')
                    ->required()
                    ->numeric()
                    ->prefix('$'),
                TextInput::make('max_price')
                    ->required()
                    ->numeric()
                    ->prefix('$'),
            ]);
    }
}
