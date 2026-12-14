<?php

namespace App\Filament\Technician\Resources\RepairJobs;

use App\Filament\Technician\Resources\RepairJobs\Pages\CreateRepairJob;
use App\Filament\Technician\Resources\RepairJobs\Pages\EditRepairJob;
use App\Filament\Technician\Resources\RepairJobs\Pages\ListRepairJobs;
use App\Filament\Technician\Resources\RepairJobs\Schemas\RepairJobForm;
use App\Filament\Technician\Resources\RepairJobs\Tables\RepairJobsTable;
use App\Models\RepairJob;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class RepairJobResource extends Resource
{
    protected static ?string $model = RepairJob::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function canViewAny(): bool
    {
        return feature_enabled('repairs');
    }

    // Technicians work on their assignments through the scoped repair actions.
    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return (auth()->user()?->can('repair.update') ?? false) && $record->getAttribute('technician_id') === auth()->id();
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function canForceDeleteAny(): bool
    {
        return false;
    }

    public static function canRestoreAny(): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('technician_id', auth()->id());
    }

    public static function form(Schema $schema): Schema
    {
        return RepairJobForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RepairJobsTable::configure($table);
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
}
