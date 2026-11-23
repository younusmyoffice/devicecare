<?php

namespace App\Filament\Admin\Resources\Products\Schemas;

use App\Enums\ProductCondition;
use App\Enums\ProductGrade;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('slug')
                    ->required(),
                TextInput::make('title')
                    ->required(),
                Select::make('brand_id')
                    ->relationship('brand', 'name')
                    ->searchable()
                    ->preload()
                    ->default(null),
                Select::make('device_model_id')
                    ->relationship('deviceModel', 'name')
                    ->searchable()
                    ->preload()
                    ->default(null),
                Select::make('condition_type')
                    ->options(ProductCondition::class)
                    ->required(),
                Select::make('grade')
                    ->options(ProductGrade::class)
                    ->required(),
                TextInput::make('cpu')
                    ->default(null),
                TextInput::make('generation')
                    ->default(null),
                TextInput::make('ram')
                    ->default(null),
                TextInput::make('storage')
                    ->default(null),
                TextInput::make('storage_type')
                    ->default(null),
                TextInput::make('screen_size')
                    ->default(null),
                TextInput::make('resolution')
                    ->default(null),
                TextInput::make('gpu')
                    ->default(null),
                TextInput::make('os')
                    ->default(null),
                TextInput::make('battery_health')
                    ->numeric()
                    ->default(null),
                TextInput::make('warranty_months')
                    ->required()
                    ->numeric()
                    ->default(6),
                TextInput::make('accessories')
                    ->default(null),
                Textarea::make('cosmetic_notes')
                    ->default(null)
                    ->columnSpanFull(),
                Textarea::make('description')
                    ->default(null)
                    ->columnSpanFull(),
                Textarea::make('usage_tags')
                    ->default(null)
                    ->columnSpanFull(),
                Textarea::make('condition_report')
                    ->default(null)
                    ->columnSpanFull(),
                TextInput::make('price')
                    ->required()
                    ->numeric()
                    ->prefix('$'),
                TextInput::make('mrp')
                    ->numeric()
                    ->default(null),
                TextInput::make('stock_qty')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('sku')
                    ->label('SKU')
                    ->default(null),
                Toggle::make('is_active')
                    ->required(),
                Toggle::make('is_featured')
                    ->required(),
                TextInput::make('seo_title')
                    ->default(null),
                TextInput::make('seo_description')
                    ->default(null),
            ]);
    }
}
