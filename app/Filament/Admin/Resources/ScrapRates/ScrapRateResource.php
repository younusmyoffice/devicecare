<?php

namespace App\Filament\Admin\Resources\ScrapRates;

use App\Filament\Admin\Resources\ScrapRates\Pages\CreateScrapRate;
use App\Filament\Admin\Resources\ScrapRates\Pages\EditScrapRate;
use App\Filament\Admin\Resources\ScrapRates\Pages\ListScrapRates;
use App\Filament\Admin\Resources\ScrapRates\Schemas\ScrapRateForm;
use App\Filament\Admin\Resources\ScrapRates\Tables\ScrapRatesTable;
use App\Filament\Resources\PermissionAwareResource;
use App\Models\ScrapRate;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ScrapRateResource extends PermissionAwareResource
{
    protected static ?string $model = ScrapRate::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Buyback & Scrap';

    public static function form(Schema $schema): Schema
    {
        return ScrapRateForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ScrapRatesTable::configure($table);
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
            'index' => ListScrapRates::route('/'),
            'create' => CreateScrapRate::route('/create'),
            'edit' => EditScrapRate::route('/{record}/edit'),
        ];
    }
}
