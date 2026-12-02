<?php

namespace App\Filament\Admin\Resources\SlaPolicies;

use App\Enums\TicketPriority;
use App\Filament\Admin\Resources\SlaPolicies\Pages\CreateSlaPolicy;
use App\Filament\Admin\Resources\SlaPolicies\Pages\EditSlaPolicy;
use App\Filament\Admin\Resources\SlaPolicies\Pages\ListSlaPolicies;
use App\Filament\Resources\PermissionAwareResource;
use App\Models\SlaPolicy;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class SlaPolicyResource extends PermissionAwareResource
{
    protected static ?string $model = SlaPolicy::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Support';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('priority')->options(collect(TicketPriority::cases())->pluck('value', 'value'))->required()->unique(ignoreRecord: true),
            TextInput::make('response_minutes')->integer()->minValue(1)->maxValue(525600)->required(),
            TextInput::make('resolution_minutes')->integer()->minValue(1)->maxValue(525600)->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('priority')->sortable(), TextColumn::make('response_minutes')->sortable(), TextColumn::make('resolution_minutes')->sortable()])->recordActions([EditAction::make()]);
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
            'index' => ListSlaPolicies::route('/'),
            'create' => CreateSlaPolicy::route('/create'),
            'edit' => EditSlaPolicy::route('/{record}/edit'),
        ];
    }
}
