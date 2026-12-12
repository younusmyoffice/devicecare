<?php

namespace App\Filament\Technician\Resources\Parts;

use App\Filament\Technician\Resources\Parts\Pages\CreatePart;
use App\Filament\Technician\Resources\Parts\Pages\EditPart;
use App\Filament\Technician\Resources\Parts\Pages\ListParts;
use App\Filament\Technician\Resources\Parts\Schemas\PartForm;
use App\Filament\Technician\Resources\Parts\Tables\PartsTable;
use App\Models\Part;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class PartResource extends Resource
{
    protected static ?string $model = Part::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function canViewAny(): bool
    {
        return feature_enabled('repairs');
    }

    public static function form(Schema $schema): Schema
    {
        return PartForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PartsTable::configure($table);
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
            'index' => ListParts::route('/'),
            'create' => CreatePart::route('/create'),
            'edit' => EditPart::route('/{record}/edit'),
        ];
    }
}
