<?php

namespace App\Filament\Admin\Resources\BuybackQuestionOptions;

use App\Filament\Admin\Resources\BuybackQuestionOptions\Pages\CreateBuybackQuestionOption;
use App\Filament\Admin\Resources\BuybackQuestionOptions\Pages\EditBuybackQuestionOption;
use App\Filament\Admin\Resources\BuybackQuestionOptions\Pages\ListBuybackQuestionOptions;
use App\Filament\Admin\Resources\BuybackQuestionOptions\Schemas\BuybackQuestionOptionForm;
use App\Filament\Admin\Resources\BuybackQuestionOptions\Tables\BuybackQuestionOptionsTable;
use App\Filament\Resources\PermissionAwareResource;
use App\Models\BuybackQuestionOption;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class BuybackQuestionOptionResource extends PermissionAwareResource
{
    protected static ?string $model = BuybackQuestionOption::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Buyback & Scrap';

    public static function form(Schema $schema): Schema
    {
        return BuybackQuestionOptionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BuybackQuestionOptionsTable::configure($table);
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
            'index' => ListBuybackQuestionOptions::route('/'),
            'create' => CreateBuybackQuestionOption::route('/create'),
            'edit' => EditBuybackQuestionOption::route('/{record}/edit'),
        ];
    }
}
