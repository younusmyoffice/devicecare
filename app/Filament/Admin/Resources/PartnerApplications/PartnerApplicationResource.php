<?php

namespace App\Filament\Admin\Resources\PartnerApplications;

use App\Filament\Admin\Resources\PartnerApplications\Pages\CreatePartnerApplication;
use App\Filament\Admin\Resources\PartnerApplications\Pages\EditPartnerApplication;
use App\Filament\Admin\Resources\PartnerApplications\Pages\ListPartnerApplications;
use App\Filament\Admin\Resources\PartnerApplications\Schemas\PartnerApplicationForm;
use App\Filament\Admin\Resources\PartnerApplications\Tables\PartnerApplicationsTable;
use App\Filament\Resources\PermissionAwareResource;
use App\Models\PartnerApplication;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class PartnerApplicationResource extends PermissionAwareResource
{
    protected static ?string $model = PartnerApplication::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Customers & Growth';

    public static function form(Schema $schema): Schema
    {
        return PartnerApplicationForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PartnerApplicationsTable::configure($table);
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
            'index' => ListPartnerApplications::route('/'),
            'create' => CreatePartnerApplication::route('/create'),
            'edit' => EditPartnerApplication::route('/{record}/edit'),
        ];
    }
}
