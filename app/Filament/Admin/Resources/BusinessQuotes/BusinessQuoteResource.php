<?php

namespace App\Filament\Admin\Resources\BusinessQuotes;

use App\Filament\Admin\Resources\BusinessQuotes\Pages\CreateBusinessQuote;
use App\Filament\Admin\Resources\BusinessQuotes\Pages\EditBusinessQuote;
use App\Filament\Admin\Resources\BusinessQuotes\Pages\ListBusinessQuotes;
use App\Filament\Admin\Resources\BusinessQuotes\Schemas\BusinessQuoteForm;
use App\Filament\Admin\Resources\BusinessQuotes\Tables\BusinessQuotesTable;
use App\Filament\Resources\PermissionAwareResource;
use App\Models\BusinessQuote;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class BusinessQuoteResource extends PermissionAwareResource
{
    protected static ?string $model = BusinessQuote::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Buyback & Scrap';

    public static function form(Schema $schema): Schema
    {
        return BusinessQuoteForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BusinessQuotesTable::configure($table);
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
            'index' => ListBusinessQuotes::route('/'),
            'create' => CreateBusinessQuote::route('/create'),
            'edit' => EditBusinessQuote::route('/{record}/edit'),
        ];
    }
}
