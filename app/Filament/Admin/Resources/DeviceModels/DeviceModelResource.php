<?php

namespace App\Filament\Admin\Resources\DeviceModels;

use App\Filament\Admin\Resources\DeviceModels\Pages\CreateDeviceModel;
use App\Filament\Admin\Resources\DeviceModels\Pages\EditDeviceModel;
use App\Filament\Admin\Resources\DeviceModels\Pages\ListDeviceModels;
use App\Filament\Admin\Resources\DeviceModels\Schemas\DeviceModelForm;
use App\Filament\Admin\Resources\DeviceModels\Tables\DeviceModelsTable;
use App\Filament\Resources\PermissionAwareResource;
use App\Models\DeviceModel;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class DeviceModelResource extends PermissionAwareResource
{
    protected static ?string $model = DeviceModel::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    public static function form(Schema $schema): Schema
    {
        return DeviceModelForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DeviceModelsTable::configure($table);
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
            'index' => ListDeviceModels::route('/'),
            'create' => CreateDeviceModel::route('/create'),
            'edit' => EditDeviceModel::route('/{record}/edit'),
        ];
    }
}
