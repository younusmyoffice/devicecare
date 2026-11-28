<?php

namespace App\Filament\Admin\Resources\ServicePrices;

use App\Filament\Admin\Resources\ServicePrices\Pages\CreateServicePrice;
use App\Filament\Admin\Resources\ServicePrices\Pages\EditServicePrice;
use App\Filament\Admin\Resources\ServicePrices\Pages\ListServicePrices;
use App\Filament\Admin\Resources\ServicePrices\Schemas\ServicePriceForm;
use App\Filament\Admin\Resources\ServicePrices\Tables\ServicePricesTable;
use App\Filament\Resources\PermissionAwareResource;
use App\Models\ServicePrice;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ServicePriceResource extends PermissionAwareResource
{
    protected static ?string $model = ServicePrice::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Repairs & Service';

    public static function form(Schema $schema): Schema
    {
        return ServicePriceForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ServicePricesTable::configure($table);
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
            'index' => ListServicePrices::route('/'),
            'create' => CreateServicePrice::route('/create'),
            'edit' => EditServicePrice::route('/{record}/edit'),
        ];
    }
}
