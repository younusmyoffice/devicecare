<?php

namespace App\Filament\Admin\Actions;

use App\Enums\RepairStatus;
use App\Models\RepairJob;
use App\Models\User;
use App\Services\RepairService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Illuminate\Validation\ValidationException;

class RepairActions
{
    /**
     * @return array<int, Action>
     */
    public static function make(): array
    {
        return [
            Action::make('assignTechnician')
                ->label('Assign')
                ->icon('heroicon-o-user-plus')
                ->color('info')
                ->visible(fn (RepairJob $record) => $record->technician_id === null && ! $record->status->isFinal())
                ->schema([
                    Select::make('technician_id')
                        ->label('Technician')
                        ->options(fn () => User::role('technician')->orderBy('name')->pluck('name', 'id'))
                        ->searchable()
                        ->required(),
                ])
                ->action(function (RepairJob $record, array $data) {
                    app(RepairService::class)->assignTechnician($record, User::findOrFail($data['technician_id']));
                    Notification::make()->success()->title('Technician assigned')->send();
                }),

            Action::make('sendQuote')
                ->label('Send quote')
                ->icon('heroicon-o-document-currency-rupee')
                ->color('warning')
                ->visible(fn (RepairJob $record) => $record->status->canTransitionTo(RepairStatus::QuoteSent))
                ->schema([
                    TextInput::make('amount')
                        ->label('Quote amount (₹)')
                        ->numeric()
                        ->minValue(1)
                        ->required()
                        ->prefix('₹'),
                    Textarea::make('diagnosis')
                        ->rows(3)
                        ->maxLength(2000)
                        ->default(fn (RepairJob $record) => $record->diagnosis),
                ])
                ->action(function (RepairJob $record, array $data) {
                    try {
                        app(RepairService::class)->sendQuote($record, (int) round($data['amount'] * 100), [], $data['diagnosis'] ?? null);
                        Notification::make()->success()->title('Quote sent to the customer')->send();
                    } catch (ValidationException $exception) {
                        Notification::make()->danger()->title('Could not send quote')->body(collect($exception->errors())->flatten()->first())->send();
                    }
                }),

            Action::make('advanceStatus')
                ->label('Update status')
                ->icon('heroicon-o-arrow-path')
                ->schema([
                    Select::make('status')
                        ->label('New status')
                        ->options(fn (RepairJob $record) => collect($record->status->allowedTransitions())
                            ->mapWithKeys(fn (RepairStatus $status) => [$status->value => $status->label()]))
                        ->required(),
                    Textarea::make('note')->rows(2)->maxLength(500),
                ])
                ->visible(fn (RepairJob $record) => count($record->status->allowedTransitions()) > 0)
                ->action(function (RepairJob $record, array $data) {
                    try {
                        app(RepairService::class)->transition(
                            $record,
                            RepairStatus::from($data['status']),
                            auth()->user(),
                            $data['note'] ?? null
                        );
                        Notification::make()->success()->title('Repair status updated')->send();
                    } catch (ValidationException $exception) {
                        Notification::make()->danger()->title('Status not changed')->body(collect($exception->errors())->flatten()->first())->send();
                    }
                }),

            Action::make('printJobCard')
                ->label('Job card')
                ->icon('heroicon-o-printer')
                ->url(fn (RepairJob $record) => route('repair.jobcard', $record->code))
                ->openUrlInNewTab(),
        ];
    }
}
