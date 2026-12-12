<?php

namespace App\Filament\Admin\Resources\RepairJobs;

use App\Filament\Admin\Resources\RepairJobs\Pages\CreateRepairJob;
use App\Filament\Admin\Resources\RepairJobs\Pages\EditRepairJob;
use App\Filament\Admin\Resources\RepairJobs\Pages\ListRepairJobs;
use App\Filament\Admin\Resources\RepairJobs\Pages\ViewRepairJob;
use App\Filament\Admin\Resources\RepairJobs\Schemas\RepairJobForm;
use App\Filament\Admin\Resources\RepairJobs\Schemas\RepairJobInfolist;
use App\Filament\Admin\Resources\RepairJobs\Tables\RepairJobsTable;
use App\Filament\Resources\PermissionAwareResource;
use App\Models\Pincode;
use App\Models\RepairJob;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class RepairJobResource extends PermissionAwareResource
{
    protected static ?string $model = RepairJob::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Repairs & Service';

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
        return RepairJobForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return RepairJobInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RepairJobsTable::configure($table);
    }

    public static function canEdit(Model $record): bool
    {
        return parent::canEdit($record) && (auth()->user()?->can('repair.update') ?? false);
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
            'index' => ListRepairJobs::route('/'),
            'create' => CreateRepairJob::route('/create'),
            'view' => ViewRepairJob::route('/{record}'),
            'edit' => EditRepairJob::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['code', 'user.name', 'user.phone'];
    }

    public static function getRecordTitleAttribute(): ?string
    {
        return 'code';
    }
}
