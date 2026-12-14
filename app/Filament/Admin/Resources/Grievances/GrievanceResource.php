<?php

namespace App\Filament\Admin\Resources\Grievances;

use App\Filament\Admin\Resources\Grievances\Pages\ListGrievances;
use App\Filament\Admin\Resources\Grievances\Pages\ViewGrievance;
use App\Filament\Resources\PermissionAwareResource;
use App\Models\Grievance;
use BackedEnum;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class GrievanceResource extends PermissionAwareResource
{
    protected static ?string $model = Grievance::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static string|\UnitEnum|null $navigationGroup = 'Customers & Growth';

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('reference'),
            TextEntry::make('status')->badge(),
            TextEntry::make('name'),
            TextEntry::make('email'),
            TextEntry::make('phone')->placeholder('-'),
            TextEntry::make('related_code')->placeholder('-'),
            TextEntry::make('subject')->columnSpanFull(),
            TextEntry::make('message')->columnSpanFull(),
            TextEntry::make('due_acknowledge_at')->dateTime(),
            TextEntry::make('due_resolve_at')->dateTime(),
            TextEntry::make('acknowledged_at')->dateTime()->placeholder('-'),
            TextEntry::make('resolved_at')->dateTime()->placeholder('-'),
            TextEntry::make('resolution')->placeholder('-')->columnSpanFull(),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGrievances::route('/'),
            'view' => ViewGrievance::route('/{record}'),
        ];
    }
}
