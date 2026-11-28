<?php

namespace App\Filament\Admin\Resources\Pincodes;

use App\Filament\Admin\Resources\Pincodes\Pages\CreatePincode;
use App\Filament\Admin\Resources\Pincodes\Pages\EditPincode;
use App\Filament\Admin\Resources\Pincodes\Pages\ListPincodes;
use App\Filament\Admin\Resources\Pincodes\Schemas\PincodeForm;
use App\Filament\Admin\Resources\Pincodes\Tables\PincodesTable;
use App\Filament\Resources\PermissionAwareResource;
use App\Models\Pincode;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class PincodeResource extends PermissionAwareResource
{
    protected static ?string $model = Pincode::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Locations';

    public static function form(Schema $schema): Schema
    {
        return PincodeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PincodesTable::configure($table);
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
            'index' => ListPincodes::route('/'),
            'create' => CreatePincode::route('/create'),
            'edit' => EditPincode::route('/{record}/edit'),
        ];
    }
}
