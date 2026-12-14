<?php

namespace App\Filament\Admin\Resources\PrivacyRequests;

use App\Filament\Admin\Resources\PrivacyRequests\Pages\ListPrivacyRequests;
use App\Filament\Admin\Resources\PrivacyRequests\Pages\ViewPrivacyRequest;
use App\Filament\Resources\PermissionAwareResource;
use App\Models\PrivacyRequest;
use BackedEnum;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class PrivacyRequestResource extends PermissionAwareResource
{
    protected static ?string $model = PrivacyRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static string|\UnitEnum|null $navigationGroup = 'Customers & Growth';

    protected static ?string $navigationLabel = 'Privacy requests';

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('reference'),
            TextEntry::make('type')->formatStateUsing(fn ($state) => PrivacyRequest::TYPES[$state] ?? $state),
            TextEntry::make('status')->badge(),
            TextEntry::make('name'),
            TextEntry::make('email'),
            TextEntry::make('phone')->placeholder('-'),
            TextEntry::make('due_at')->dateTime(),
            TextEntry::make('completed_at')->dateTime()->placeholder('-'),
            TextEntry::make('outcome')->placeholder('-')->columnSpanFull(),
            TextEntry::make('payload')->formatStateUsing(fn ($state) => collect($state ?? [])->map(fn ($v, $k) => "{$k}: {$v}")->join("\n"))->columnSpanFull(),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPrivacyRequests::route('/'),
            'view' => ViewPrivacyRequest::route('/{record}'),
        ];
    }
}
