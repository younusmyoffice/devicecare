<?php

namespace App\Filament\Admin\Resources\RewardTransactions\Pages;

use App\Filament\Admin\Resources\RewardTransactions\RewardTransactionResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditRewardTransaction extends EditRecord
{
    protected static string $resource = RewardTransactionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
