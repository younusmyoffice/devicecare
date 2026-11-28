<?php

namespace App\Filament\Admin\Resources\RewardTransactions;

use App\Filament\Admin\Resources\RewardTransactions\Pages\CreateRewardTransaction;
use App\Filament\Admin\Resources\RewardTransactions\Pages\EditRewardTransaction;
use App\Filament\Admin\Resources\RewardTransactions\Pages\ListRewardTransactions;
use App\Filament\Admin\Resources\RewardTransactions\Schemas\RewardTransactionForm;
use App\Filament\Admin\Resources\RewardTransactions\Tables\RewardTransactionsTable;
use App\Filament\Resources\PermissionAwareResource;
use App\Models\RewardTransaction;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class RewardTransactionResource extends PermissionAwareResource
{
    protected static ?string $model = RewardTransaction::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Customers & Growth';

    public static function form(Schema $schema): Schema
    {
        return RewardTransactionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RewardTransactionsTable::configure($table);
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
            'index' => ListRewardTransactions::route('/'),
            'create' => CreateRewardTransaction::route('/create'),
            'edit' => EditRewardTransaction::route('/{record}/edit'),
        ];
    }
}
