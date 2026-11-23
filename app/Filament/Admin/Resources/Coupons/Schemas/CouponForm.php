<?php

namespace App\Filament\Admin\Resources\Coupons\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class CouponForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->required(),
                TextInput::make('type')
                    ->required()
                    ->default('percent'),
                TextInput::make('value')
                    ->required()
                    ->numeric(),
                TextInput::make('min_order')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('max_discount')
                    ->numeric()
                    ->default(null),
                TextInput::make('usage_limit')
                    ->numeric()
                    ->default(null),
                TextInput::make('used_count')
                    ->required()
                    ->numeric()
                    ->default(0),
                DateTimePicker::make('valid_from'),
                DateTimePicker::make('valid_to'),
                Toggle::make('is_active')
                    ->required(),
            ]);
    }
}
