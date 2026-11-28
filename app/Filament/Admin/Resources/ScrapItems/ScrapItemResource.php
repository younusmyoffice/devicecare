<?php

namespace App\Filament\Admin\Resources\ScrapItems;

use App\Filament\Admin\Resources\ScrapItems\Pages\CreateScrapItem;
use App\Filament\Admin\Resources\ScrapItems\Pages\EditScrapItem;
use App\Filament\Admin\Resources\ScrapItems\Pages\ListScrapItems;
use App\Filament\Admin\Resources\ScrapItems\Schemas\ScrapItemForm;
use App\Filament\Admin\Resources\ScrapItems\Tables\ScrapItemsTable;
use App\Filament\Resources\PermissionAwareResource;
use App\Models\ScrapItem;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ScrapItemResource extends PermissionAwareResource
{
    protected static ?string $model = ScrapItem::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Buyback & Scrap';

    public static function form(Schema $schema): Schema
    {
        return ScrapItemForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ScrapItemsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListScrapItems::route('/'),
            'create' => CreateScrapItem::route('/create'),
            'edit' => EditScrapItem::route('/{record}/edit'),
        ];
    }
}
