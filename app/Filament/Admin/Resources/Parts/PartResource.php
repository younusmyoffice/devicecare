<?php

namespace App\Filament\Admin\Resources\Parts;

use App\Filament\Admin\Resources\Parts\Pages\CreatePart;
use App\Filament\Admin\Resources\Parts\Pages\EditPart;
use App\Filament\Admin\Resources\Parts\Pages\ListParts;
use App\Filament\Admin\Resources\Parts\Schemas\PartForm;
use App\Filament\Admin\Resources\Parts\Tables\PartsTable;
use App\Filament\Resources\PermissionAwareResource;
use App\Models\Part;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class PartResource extends PermissionAwareResource
{
    protected static ?string $model = Part::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Repairs & Service';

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

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'sku'];
    }

    public static function getRecordTitleAttribute(): ?string
    {
        return 'name';
    }
}
