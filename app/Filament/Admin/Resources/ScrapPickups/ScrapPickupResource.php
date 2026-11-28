<?php

namespace App\Filament\Admin\Resources\ScrapPickups;

use App\Filament\Admin\Resources\ScrapPickups\Pages\CreateScrapPickup;
use App\Filament\Admin\Resources\ScrapPickups\Pages\EditScrapPickup;
use App\Filament\Admin\Resources\ScrapPickups\Pages\ListScrapPickups;
use App\Filament\Admin\Resources\ScrapPickups\Schemas\ScrapPickupForm;
use App\Filament\Admin\Resources\ScrapPickups\Tables\ScrapPickupsTable;
use App\Filament\Resources\PermissionAwareResource;
use App\Models\Pincode;
use App\Models\ScrapPickup;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class ScrapPickupResource extends PermissionAwareResource
{
    protected static ?string $model = ScrapPickup::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Buyback & Scrap';

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $cityId = auth()->user()?->city_id;

        if ($cityId && ! auth()->user()->hasRole('super_admin')) {
            $query->whereIn('pincode', Pincode::where('city_id', $cityId)->select('pincode'));
        }

        return $query;
    }

    public static function form(Schema $schema): Schema
    {
        return ScrapPickupForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ScrapPickupsTable::configure($table);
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
            'index' => ListScrapPickups::route('/'),
            'create' => CreateScrapPickup::route('/create'),
            'edit' => EditScrapPickup::route('/{record}/edit'),
        ];
    }
}
