<?php

namespace App\Filament\Admin\Resources\CannedReplies;

use App\Filament\Admin\Resources\CannedReplies\Pages\CreateCannedReply;
use App\Filament\Admin\Resources\CannedReplies\Pages\EditCannedReply;
use App\Filament\Admin\Resources\CannedReplies\Pages\ListCannedReplies;
use App\Filament\Resources\PermissionAwareResource;
use App\Models\CannedReply;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class CannedReplyResource extends PermissionAwareResource
{
    protected static ?string $model = CannedReply::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Support';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')->required()->maxLength(255),
            Textarea::make('body')->required()->maxLength(5000),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('title')->sortable(), TextColumn::make('updated_at')->sortable()])->recordActions([EditAction::make()]);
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
            'index' => ListCannedReplies::route('/'),
            'create' => CreateCannedReply::route('/create'),
            'edit' => EditCannedReply::route('/{record}/edit'),
        ];
    }
}
