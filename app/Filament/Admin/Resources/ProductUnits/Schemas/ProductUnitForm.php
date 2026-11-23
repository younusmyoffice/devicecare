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
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('inventory_unit_id')
                    ->relationship('inventoryUnit', 'name')
                    ->searchable()
                    ->preload()
                    ->default(null),
                TextInput::make('serial_no')
                    ->default(null),
                TextInput::make('status')
                    ->required()
                    ->default('available'),
                Select::make('order_id')
                    ->relationship('order', 'code')
                    ->searchable()
                    ->preload(),
            ]);
    }
}
