<?php

namespace App\Filament\Admin\Resources\InventoryUnits\Schemas;

use App\Enums\InventoryStage;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class InventoryUnitForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->required(),
                TextInput::make('source_type')
                    ->required()
                    ->default('buyback'),
                TextInput::make('source_id')
                    ->numeric()
                    ->default(null),
                Select::make('device_model_id')
                    ->relationship('deviceModel', 'name')
                    ->searchable()
                    ->preload()
                    ->default(null),
                Select::make('brand_id')
                    ->relationship('brand', 'name')
                    ->searchable()
                    ->preload()
                    ->default(null),
                Select::make('supplier_id')
                    ->relationship('supplier', 'name')
                    ->searchable()
                    ->preload()
                    ->default(null),
                TextInput::make('name')
                    ->required(),
                TextInput::make('serial_no')
                    ->default(null),
                TextInput::make('imei')
                    ->default(null),
                TextInput::make('grade')
                    ->default(null),
                TextInput::make('purchase_cost')
                    ->label('Purchase cost (paise)')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('refurb_cost')
                    ->label('Refurbishment cost (paise)')
                    ->required()
                    ->numeric()
                    ->default(0),
                Select::make('stage')
                    ->options(InventoryStage::class)
                    ->default('acquired')
                    ->required(),
                Select::make('product_unit_id')
                    ->relationship('productUnit', 'serial_no')
                    ->searchable()
                    ->preload()
                    ->default(null),
                TextInput::make('sold_price')
                    ->label('Sold price (paise)')
                    ->numeric()
                    ->default(null),
                Textarea::make('notes')
                    ->default(null)
                    ->columnSpanFull(),
                DateTimePicker::make('acquired_at'),
                DateTimePicker::make('listed_at'),
                DateTimePicker::make('sold_at'),
            ]);
    }
}
