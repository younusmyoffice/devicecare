<?php

namespace App\Filament\Agent\Resources\BuybackRequests;

use App\Filament\Agent\Resources\BuybackRequests\Pages\CreateBuybackRequest;
use App\Filament\Agent\Resources\BuybackRequests\Pages\EditBuybackRequest;
use App\Filament\Agent\Resources\BuybackRequests\Pages\ListBuybackRequests;
use App\Filament\Agent\Resources\BuybackRequests\Schemas\BuybackRequestForm;
use App\Filament\Agent\Resources\BuybackRequests\Tables\BuybackRequestsTable;
use App\Models\BuybackRequest;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class BuybackRequestResource extends Resource
{
    protected static ?string $model = BuybackRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function canViewAny(): bool
    {
        return feature_enabled('buyback');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('agent_id', auth()->id());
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
