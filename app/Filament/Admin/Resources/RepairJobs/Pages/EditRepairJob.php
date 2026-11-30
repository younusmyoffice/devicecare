<?php

namespace App\Filament\Admin\Resources\RepairJobs\Pages;

use App\Filament\Admin\Resources\RepairJobs\RepairJobResource;
use App\Models\Part;
use App\Models\RepairJob;
use App\Services\PartStockService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\EditRecord;

class EditRepairJob extends EditRecord
{
    protected static string $resource = RepairJobResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('usePart')
                ->label('Use repair part')
                ->schema([
                    Select::make('part_id')->options(fn () => Part::where('is_active', true)->pluck('name', 'id'))->searchable()->required(),
                    TextInput::make('qty')->integer()->minValue(1)->required(),
                ])
                ->action(function (RepairJob $record, array $data): void {
                    $part = Part::where('is_active', true)->findOrFail($data['part_id']);
                    app(PartStockService::class)->useForRepair($record, $part, (int) $data['qty']);
                }),
            ViewAction::make(),
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
