<?php

namespace App\Filament\Admin\Resources\StockMovements\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class StockMovementForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('part_id')
                    ->relationship('part', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                TextInput::make('type')
                    ->required(),
                TextInput::make('qty')->integer()->helperText('Use a negative quantity to consume stock and a positive quantity to receive stock.')
                    ->required()
                    ->numeric(),
                TextInput::make('unit_cost')
                    ->required()
                    ->numeric()
                    ->default(0)
                    ->prefix('₹'),
                TextInput::make('reference_type')
                    ->default(null),
                TextInput::make('reference_id')
                    ->numeric()
                    ->default(null),
                TextInput::make('note')
                    ->default(null),
            ]);
    }
}
