<?php

namespace App\Filament\Admin\Resources\ProductUnits;

use App\Filament\Admin\Resources\ProductUnits\Pages\CreateProductUnit;
use App\Filament\Admin\Resources\ProductUnits\Pages\EditProductUnit;
use App\Filament\Admin\Resources\ProductUnits\Pages\ListProductUnits;
use App\Filament\Admin\Resources\ProductUnits\Schemas\ProductUnitForm;
use App\Filament\Admin\Resources\ProductUnits\Tables\ProductUnitsTable;
use App\Filament\Resources\PermissionAwareResource;
use App\Models\ProductUnit;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ProductUnitResource extends PermissionAwareResource
{
    protected static ?string $model = ProductUnit::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Shop';

    public static function form(Schema $schema): Schema
    {
        return ProductUnitForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ProductUnitsTable::configure($table);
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
            'index' => ListProductUnits::route('/'),
            'create' => CreateProductUnit::route('/create'),
            'edit' => EditProductUnit::route('/{record}/edit'),
        ];
    }
}
