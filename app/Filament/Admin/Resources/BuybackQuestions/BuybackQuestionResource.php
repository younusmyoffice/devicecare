<?php

namespace App\Filament\Admin\Resources\BuybackQuestions;

use App\Filament\Admin\Resources\BuybackQuestions\Pages\CreateBuybackQuestion;
use App\Filament\Admin\Resources\BuybackQuestions\Pages\EditBuybackQuestion;
use App\Filament\Admin\Resources\BuybackQuestions\Pages\ListBuybackQuestions;
use App\Filament\Admin\Resources\BuybackQuestions\Schemas\BuybackQuestionForm;
use App\Filament\Admin\Resources\BuybackQuestions\Tables\BuybackQuestionsTable;
use App\Filament\Resources\PermissionAwareResource;
use App\Models\BuybackQuestion;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class BuybackQuestionResource extends PermissionAwareResource
{
    protected static ?string $model = BuybackQuestion::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Buyback & Scrap';

    public static function form(Schema $schema): Schema
    {
        return BuybackQuestionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BuybackQuestionsTable::configure($table);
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
            'index' => ListBuybackQuestions::route('/'),
            'create' => CreateBuybackQuestion::route('/create'),
            'edit' => EditBuybackQuestion::route('/{record}/edit'),
        ];
    }
}
