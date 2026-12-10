<?php

namespace App\Filament\Admin\Resources\Products\Schemas;

use App\Enums\ProductCondition;
use App\Enums\ProductGrade;
use Filament\Forms\Components\FileUpload;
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
                FileUpload::make('photos')
                    ->label('Product photos')
                    ->helperText('The first photo is the primary image. Alt text is generated from the title; use Settings → Bulk media when you need WebP conversion.')
                    ->image()
                    ->multiple()
                    ->reorderable()
                    ->disk('public')
                    ->directory('products')
                    ->visibility('public')
                    ->imageResizeTargetWidth(1600)
                    ->maxFiles(8)
                    ->maxSize(8192)
                    ->columnSpanFull(),
                Textarea::make('usage_tags')
                    ->default(null)
                    ->columnSpanFull(),
                Textarea::make('condition_report')
                    ->default(null)
                    ->columnSpanFull(),
                TextInput::make('price')
                    ->label('Price (paise)')
                    ->required()
                    ->numeric()
                    ->helperText('Example: ₹33,999 is 3399900 paise.'),
                TextInput::make('mrp')
                    ->label('MRP (paise)')
                    ->numeric()
                    ->default(null),
                TextInput::make('stock_qty')
                    ->required()
                    ->numeric()
                    ->helperText('Must match the available serial units. Use “Sync stock” after adding or removing units.')
                    ->default(0),
                TextInput::make('sku')
                    ->label('SKU')
                    ->default(null),
                Toggle::make('is_active')
                    ->required(),
                Toggle::make('is_featured')
                    ->required(),
                Textarea::make('admin_note')
                    ->label('Internal note (not shown on the site)')
                    ->helperText('Use this for review status, stock discrepancies or other staff-only notes.')
                    ->default(null)
                    ->columnSpanFull(),
                TextInput::make('seo_title')
                    ->default(null),
                TextInput::make('seo_description')
                    ->default(null),
            ]);
    }
}
