<?php

namespace App\Filament\Admin\Resources\DeviceCategories;

use App\Filament\Admin\Resources\DeviceCategories\Pages\CreateDeviceCategory;
use App\Filament\Admin\Resources\DeviceCategories\Pages\EditDeviceCategory;
use App\Filament\Admin\Resources\DeviceCategories\Pages\ListDeviceCategories;
use App\Filament\Admin\Resources\DeviceCategories\Schemas\DeviceCategoryForm;
use App\Filament\Admin\Resources\DeviceCategories\Tables\DeviceCategoriesTable;
use App\Filament\Resources\PermissionAwareResource;
use App\Models\DeviceCategory;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class DeviceCategoryResource extends PermissionAwareResource
{
    protected static ?string $model = DeviceCategory::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    public static function form(Schema $schema): Schema
    {
        return DeviceCategoryForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DeviceCategoriesTable::configure($table);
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
            'index' => ListDeviceCategories::route('/'),
            'create' => CreateDeviceCategory::route('/create'),
            'edit' => EditDeviceCategory::route('/{record}/edit'),
        ];
    }
}
