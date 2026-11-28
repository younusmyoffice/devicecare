<?php

namespace App\Filament\Admin\Resources\AmcContracts;

use App\Filament\Admin\Resources\AmcContracts\Pages\CreateAmcContract;
use App\Filament\Admin\Resources\AmcContracts\Pages\EditAmcContract;
use App\Filament\Admin\Resources\AmcContracts\Pages\ListAmcContracts;
use App\Filament\Admin\Resources\AmcContracts\Schemas\AmcContractForm;
use App\Filament\Admin\Resources\AmcContracts\Tables\AmcContractsTable;
use App\Filament\Resources\PermissionAwareResource;
use App\Models\AmcContract;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class AmcContractResource extends PermissionAwareResource
{
    protected static ?string $model = AmcContract::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Finance';

    public static function form(Schema $schema): Schema
    {
        return AmcContractForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AmcContractsTable::configure($table);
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
            'index' => ListAmcContracts::route('/'),
            'create' => CreateAmcContract::route('/create'),
            'edit' => EditAmcContract::route('/{record}/edit'),
        ];
    }
}
