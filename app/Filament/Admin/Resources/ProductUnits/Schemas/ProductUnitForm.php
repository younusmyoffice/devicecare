<?php

namespace App\Filament\Admin\Resources\ProductUnits\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ProductUnitForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('product_id')
                    ->relationship('product', 'title')
                    ->required(),
                Select::make('inventory_unit_id')
                    ->relationship('inventoryUnit', 'name')
                    ->default(null),
                TextInput::make('serial_no')
                    ->default(null),
                TextInput::make('status')
                    ->required()
                    ->default('available'),
                TextInput::make('order_id')
                    ->numeric()
                    ->default(null),
            ]);
    }
}
