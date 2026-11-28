<?php

namespace App\Filament\Admin\Resources\TimeSlots;

use App\Filament\Admin\Resources\TimeSlots\Pages\CreateTimeSlot;
use App\Filament\Admin\Resources\TimeSlots\Pages\EditTimeSlot;
use App\Filament\Admin\Resources\TimeSlots\Pages\ListTimeSlots;
use App\Filament\Admin\Resources\TimeSlots\Schemas\TimeSlotForm;
use App\Filament\Admin\Resources\TimeSlots\Tables\TimeSlotsTable;
use App\Filament\Resources\PermissionAwareResource;
use App\Models\TimeSlot;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class TimeSlotResource extends PermissionAwareResource
{
    protected static ?string $model = TimeSlot::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Locations';

    public static function form(Schema $schema): Schema
    {
        return TimeSlotForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TimeSlotsTable::configure($table);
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
            'index' => ListTimeSlots::route('/'),
            'create' => CreateTimeSlot::route('/create'),
            'edit' => EditTimeSlot::route('/{record}/edit'),
        ];
    }
}
