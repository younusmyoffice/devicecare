<?php

namespace App\Filament\Admin\Resources\BuybackBasePrices;

use App\Filament\Admin\Resources\BuybackBasePrices\Pages\CreateBuybackBasePrice;
use App\Filament\Admin\Resources\BuybackBasePrices\Pages\EditBuybackBasePrice;
use App\Filament\Admin\Resources\BuybackBasePrices\Pages\ListBuybackBasePrices;
use App\Filament\Admin\Resources\BuybackBasePrices\Schemas\BuybackBasePriceForm;
use App\Filament\Admin\Resources\BuybackBasePrices\Tables\BuybackBasePricesTable;
use App\Filament\Resources\PermissionAwareResource;
use App\Models\BuybackBasePrice;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class BuybackBasePriceResource extends PermissionAwareResource
{
    protected static ?string $model = BuybackBasePrice::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Buyback & Scrap';

    public static function form(Schema $schema): Schema
    {
        return BuybackBasePriceForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BuybackBasePricesTable::configure($table);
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
            'index' => ListBuybackBasePrices::route('/'),
            'create' => CreateBuybackBasePrice::route('/create'),
            'edit' => EditBuybackBasePrice::route('/{record}/edit'),
        ];
    }
}
