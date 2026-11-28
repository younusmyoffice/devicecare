<?php

namespace App\Filament\Admin\Resources\WarrantyClaims;

use App\Filament\Admin\Resources\WarrantyClaims\Pages\CreateWarrantyClaim;
use App\Filament\Admin\Resources\WarrantyClaims\Pages\EditWarrantyClaim;
use App\Filament\Admin\Resources\WarrantyClaims\Pages\ListWarrantyClaims;
use App\Filament\Admin\Resources\WarrantyClaims\Schemas\WarrantyClaimForm;
use App\Filament\Admin\Resources\WarrantyClaims\Tables\WarrantyClaimsTable;
use App\Filament\Resources\PermissionAwareResource;
use App\Models\WarrantyClaim;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class WarrantyClaimResource extends PermissionAwareResource
{
    protected static ?string $model = WarrantyClaim::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Repairs & Service';

    public static function form(Schema $schema): Schema
    {
        return WarrantyClaimForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return WarrantyClaimsTable::configure($table);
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
            'index' => ListWarrantyClaims::route('/'),
            'create' => CreateWarrantyClaim::route('/create'),
            'edit' => EditWarrantyClaim::route('/{record}/edit'),
        ];
    }
}
