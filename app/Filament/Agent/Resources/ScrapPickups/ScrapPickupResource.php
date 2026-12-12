<?php

namespace App\Filament\Agent\Resources\ScrapPickups;

use App\Filament\Agent\Resources\ScrapPickups\Pages\CreateScrapPickup;
use App\Filament\Agent\Resources\ScrapPickups\Pages\EditScrapPickup;
use App\Filament\Agent\Resources\ScrapPickups\Pages\ListScrapPickups;
use App\Filament\Agent\Resources\ScrapPickups\Schemas\ScrapPickupForm;
use App\Filament\Agent\Resources\ScrapPickups\Tables\ScrapPickupsTable;
use App\Models\ScrapPickup;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ScrapPickupResource extends Resource
{
    protected static ?string $model = ScrapPickup::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function canViewAny(): bool
    {
        return feature_enabled('scrap');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('agent_id', auth()->id());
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
