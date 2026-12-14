<?php

namespace App\Filament\Admin\Resources\Services\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ServiceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('category_id')
                    ->relationship('category', 'name')
                    ->searchable()
                    ->preload()
                    ->default(null),
                TextInput::make('name')
                    ->required(),
                TextInput::make('slug')
                    ->required(),
                Textarea::make('description')
                    ->default(null)
                    ->columnSpanFull(),
                // Owner decision: 30 days for every repair, nothing for diagnosis
                // and data work. Staff cannot choose another period.
                Select::make('warranty_days')
                    ->required()
                    ->options([30 => '30 days', 0 => 'No warranty'])
                    ->default(30)
                    ->helperText('Set by the repair policy. Use “No warranty” only for diagnosis, data backup and data recovery.'),
                TextInput::make('turnaround')
                    ->maxLength(60)
                    ->placeholder('e.g. 2–4 days'),
                TextInput::make('base_price')
                    ->required()
                    ->numeric()
                    ->default(0)
                    ->prefix('₹'),
                Toggle::make('is_active')
                    ->required(),
                TextInput::make('sort_order')
                    ->required()
                    ->numeric()
                    ->default(0),
            ]);
    }
}
