<?php

namespace App\Filament\Admin\Resources\AmcPlans\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class AmcPlanForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required(),
                TextInput::make('slug')
                    ->required(),
                Textarea::make('description')
                    ->default(null)
                    ->columnSpanFull(),
                TextInput::make('price_per_device')
                    ->required()
                    ->numeric(),
                TextInput::make('min_devices')
                    ->required()
                    ->numeric()
                    ->default(1),
                TextInput::make('duration_months')
                    ->required()
                    ->numeric()
                    ->default(12),
                Textarea::make('features')
                    ->default(null)
                    ->columnSpanFull(),
                Toggle::make('is_active')
                    ->required(),
            ]);
    }
}
