<?php

namespace App\Filament\Admin\Actions;

use App\Enums\PaymentMethod;
use App\Enums\RepairStatus;
use App\Models\RepairJob;
use App\Models\User;
use App\Services\RepairService;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Illuminate\Validation\ValidationException;

class RepairActions
{
    /** @return list<RepairStatus> */
    public static function statusChoices(RepairJob $job): array
    {
        return array_values(array_filter($job->status->allowedTransitions(), fn (RepairStatus $status) => ! in_array($status, [
            RepairStatus::TechnicianAssigned, RepairStatus::QuoteSent, RepairStatus::Approved, RepairStatus::Rejected,
            RepairStatus::Delivered, RepairStatus::Completed,
        ], true) && ! ($job->status === RepairStatus::Diagnosed && in_array($status, [RepairStatus::InProgress, RepairStatus::Ready], true))));
    }

    public static function canCollect(RepairJob $job): bool
    {
        return auth()->user()?->hasAnyRole(['admin', 'super_admin']) && auth()->user()->can('repair.update')
            && in_array($job->status, [RepairStatus::Ready, RepairStatus::Delivered], true)
            && $job->invoiceTotal() > $job->amount_paid;
    }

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
                ->visible(fn (RepairJob $record) => auth()->user()?->can('repair.assign')
                    && $record->technician_id === null
                    && ! $record->status->isFinal())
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
                ->visible(fn (RepairJob $record) => auth()->user()?->can('repair.quote')
                    && $record->status->canTransitionTo(RepairStatus::QuoteSent))
                ->schema([
                    TextInput::make('amount')
                        ->label('Quote amount (₹)')
                        ->helperText(fn (RepairJob $record) => 'The booked pickup fee of '.money($record->address_snapshot['pickup_charge_paise'] ?? 0).' is added automatically.')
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
                        ->options(fn (RepairJob $record) => collect(self::statusChoices($record))
                            ->mapWithKeys(fn (RepairStatus $status) => [$status->value => $status->label()]))
                        ->required(),
                    Textarea::make('note')->rows(2)->maxLength(500),
                ])
                ->visible(fn (RepairJob $record) => auth()->user()?->can('repair.update')
                    && count(self::statusChoices($record)) > 0)
                ->action(function (RepairJob $record, array $data) {
                    try {
                        abort_unless(in_array(RepairStatus::tryFrom($data['status']), self::statusChoices($record), true), 403);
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

            Action::make('uploadPhotos')
                ->label('Photos')
                ->icon('heroicon-o-camera')
                ->color('gray')
                ->visible(fn () => auth()->user()?->can('repair.update'))
                ->schema([
                    FileUpload::make('photos')
                        ->label('Before / after photos')
                        ->image()->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                        ->multiple()
                        ->maxFiles(8)
                        ->maxSize(5120)
                        ->disk('public')
                        ->directory(fn (RepairJob $record) => 'repairs/'.$record->code)
                        ->required(),
                ])
                ->action(function (RepairJob $record, array $data): void {
                    $record->update([
                        'photos' => array_values(array_merge($record->photos ?? [], $data['photos'] ?? [])),
                    ]);

                    Notification::make()->success()->title('Photos attached')->send();
                }),

            Action::make('sendDeliveryCode')
                ->label('Send delivery code')
                ->icon('heroicon-o-device-phone-mobile')
                ->color('info')
                ->requiresConfirmation()
                ->modalDescription('Sends a fresh 6-digit hand-over code to the customer.')
                ->visible(fn (RepairJob $record) => auth()->user()?->can('repair.update')
                    && $record->status === RepairStatus::Ready)
                ->action(function (RepairJob $record): void {
                    app(RepairService::class)->issueDeliveryOtp($record);
                    Notification::make()->success()->title('Delivery code sent')->send();
                }),

            Action::make('deliver')
                ->label('Deliver')
                ->icon('heroicon-o-check-badge')
                ->color('success')
                ->visible(fn (RepairJob $record) => auth()->user()?->can('repair.update')
                    && $record->status->canTransitionTo(RepairStatus::Delivered))
                ->schema([
                    TextInput::make('otp')
                        ->label('Customer hand-over code')
                        ->required()
                        ->length(6)
                        ->helperText('Ask the customer for the 6-digit code sent when the device was marked ready.'),
                ])
                ->action(function (RepairJob $record, array $data): void {
                    try {
                        app(RepairService::class)->deliver($record, (string) $data['otp'], auth()->user());
                        Notification::make()->success()->title('Device delivered')->send();
                    } catch (ValidationException $exception) {
                        Notification::make()->danger()->title('Could not complete delivery')->body(collect($exception->errors())->flatten()->first())->send();
                    }
                }),

            Action::make('collectPayment')
                ->label('Record payment')
                ->visible(fn (RepairJob $record) => self::canCollect($record))
                ->modalDescription(fn (RepairJob $record) => 'Confirm receipt of '.money($record->invoiceTotal() - $record->amount_paid).' in full.')
                ->schema([Select::make('method')->label('Payment method')->options(['cash' => 'Cash', 'upi' => 'UPI'])->required()])
                ->action(function (RepairJob $record, array $data) {
                    abort_unless(self::canCollect($record) && in_array($data['method'], ['cash', 'upi'], true), 403);
                    app(RepairService::class)->recordPayment($record, PaymentMethod::from($data['method']),
                        $record->invoiceTotal() - $record->amount_paid, auth()->user());
                    Notification::make()->success()->title('Payment recorded')->send();
                }),

            Action::make('printJobCard')
                ->label('Job card')
                ->visible(fn (RepairJob $record) => auth()->user()?->can('downloadJobCard', $record))
                ->icon('heroicon-o-printer')
                ->url(fn (RepairJob $record) => route('repair.jobcard', $record->code))
                ->openUrlInNewTab(),
        ];
    }
}
