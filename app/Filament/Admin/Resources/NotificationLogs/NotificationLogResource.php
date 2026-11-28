<?php

namespace App\Filament\Admin\Resources\NotificationLogs;

use App\Filament\Admin\Resources\NotificationLogs\Pages\CreateNotificationLog;
use App\Filament\Admin\Resources\NotificationLogs\Pages\EditNotificationLog;
use App\Filament\Admin\Resources\NotificationLogs\Pages\ListNotificationLogs;
use App\Filament\Admin\Resources\NotificationLogs\Schemas\NotificationLogForm;
use App\Filament\Admin\Resources\NotificationLogs\Tables\NotificationLogsTable;
use App\Filament\Resources\PermissionAwareResource;
use App\Models\NotificationLog;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class NotificationLogResource extends PermissionAwareResource
{
    protected static ?string $model = NotificationLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    public static function form(Schema $schema): Schema
    {
        return NotificationLogForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return NotificationLogsTable::configure($table);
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
            'index' => ListNotificationLogs::route('/'),
            'create' => CreateNotificationLog::route('/create'),
            'edit' => EditNotificationLog::route('/{record}/edit'),
        ];
    }
}
