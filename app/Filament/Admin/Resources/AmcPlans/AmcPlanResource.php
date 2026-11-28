<?php

namespace App\Filament\Admin\Resources\AmcPlans;

use App\Filament\Admin\Resources\AmcPlans\Pages\CreateAmcPlan;
use App\Filament\Admin\Resources\AmcPlans\Pages\EditAmcPlan;
use App\Filament\Admin\Resources\AmcPlans\Pages\ListAmcPlans;
use App\Filament\Admin\Resources\AmcPlans\Schemas\AmcPlanForm;
use App\Filament\Admin\Resources\AmcPlans\Tables\AmcPlansTable;
use App\Filament\Resources\PermissionAwareResource;
use App\Models\AmcPlan;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class AmcPlanResource extends PermissionAwareResource
{
    protected static ?string $model = AmcPlan::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Finance';

    public static function form(Schema $schema): Schema
    {
        return AmcPlanForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AmcPlansTable::configure($table);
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
            'index' => ListAmcPlans::route('/'),
            'create' => CreateAmcPlan::route('/create'),
            'edit' => EditAmcPlan::route('/{record}/edit'),
        ];
    }
}
