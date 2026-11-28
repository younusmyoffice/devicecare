<?php

namespace App\Filament\Admin\Resources\BuybackRequests;

use App\Filament\Admin\Resources\BuybackRequests\Pages\CreateBuybackRequest;
use App\Filament\Admin\Resources\BuybackRequests\Pages\EditBuybackRequest;
use App\Filament\Admin\Resources\BuybackRequests\Pages\ListBuybackRequests;
use App\Filament\Admin\Resources\BuybackRequests\Schemas\BuybackRequestForm;
use App\Filament\Admin\Resources\BuybackRequests\Tables\BuybackRequestsTable;
use App\Filament\Resources\PermissionAwareResource;
use App\Models\BuybackRequest;
use App\Models\Pincode;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class BuybackRequestResource extends PermissionAwareResource
{
    protected static ?string $model = BuybackRequest::class;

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
        return BuybackRequestForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BuybackRequestsTable::configure($table);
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
            'index' => ListBuybackRequests::route('/'),
            'create' => CreateBuybackRequest::route('/create'),
            'edit' => EditBuybackRequest::route('/{record}/edit'),
        ];
    }
}
