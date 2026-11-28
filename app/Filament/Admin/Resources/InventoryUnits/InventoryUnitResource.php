<?php

namespace App\Filament\Admin\Resources\InventoryUnits;

use App\Filament\Admin\Resources\InventoryUnits\Pages\CreateInventoryUnit;
use App\Filament\Admin\Resources\InventoryUnits\Pages\EditInventoryUnit;
use App\Filament\Admin\Resources\InventoryUnits\Pages\ListInventoryUnits;
use App\Filament\Admin\Resources\InventoryUnits\Schemas\InventoryUnitForm;
use App\Filament\Admin\Resources\InventoryUnits\Tables\InventoryUnitsTable;
use App\Filament\Resources\PermissionAwareResource;
use App\Models\InventoryUnit;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class InventoryUnitResource extends PermissionAwareResource
{
    protected static ?string $model = InventoryUnit::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Shop';

    public static function form(Schema $schema): Schema
    {
        return InventoryUnitForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return InventoryUnitsTable::configure($table);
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
            'index' => ListInventoryUnits::route('/'),
            'create' => CreateInventoryUnit::route('/create'),
            'edit' => EditInventoryUnit::route('/{record}/edit'),
        ];
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['code', 'serial_no', 'imei'];
    }

    public static function getRecordTitleAttribute(): ?string
    {
        return 'code';
    }
}
