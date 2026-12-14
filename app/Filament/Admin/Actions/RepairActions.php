<?php

namespace App\Filament\Admin\Actions;

use App\Enums\PaymentMethod;
use App\Enums\RepairStatus;
use App\Enums\ServiceMode;
use App\Models\RepairJob;
use App\Models\User;
use App\Services\DeviceIntakeService;
use App\Services\RepairDispatch;
use App\Services\RepairService;
use App\Services\StaffAuthorityService;
use App\Services\UnclaimedDeviceService;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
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
            Action::make('runs')->label('Pickup and drop sheet')->url(fn (RepairJob $record) => route('staff.runs', ['day' => ($record->drop_at ?? $record->slot_date)?->toDateString()]))->visible(fn (RepairJob $record) => $record->service_mode === ServiceMode::PickupDrop && RepairDispatch::allowed(auth()->user())),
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
                    Checkbox::make('uncertain')->label('Uncertain outcome')->live(),
                    Textarea::make('warning_reason')->label('Reason the fault may return')->required(fn (Get $get) => (bool) $get('uncertain'))->visible(fn (Get $get) => (bool) $get('uncertain'))->maxLength(1000),
                    Textarea::make('diagnosis')
                        ->rows(3)
                        ->maxLength(2000)
                        ->default(fn (RepairJob $record) => $record->diagnosis),
                ])
                ->action(function (RepairJob $record, array $data) {
                    try {
                        if ($data['uncertain'] ?? false) {
                            $record = app(RepairService::class)->flagUncertain($record, $data['warning_reason'], auth()->user());
                        }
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
                        ->disk('local')->visibility('private')->preventFilePathTampering()
                        ->directory(fn (RepairJob $record) => 'repairs/'.$record->code)
                        ->required(),
                ])
                ->action(function (RepairJob $record, array $data): void {
                    abort_unless(auth()->user()->can('repair.update') && DeviceIntakeService::canRecord($record, auth()->user()), 403);
                    if (count($record->photos ?? []) + count($data['photos'] ?? []) > 8) {
                        throw ValidationException::withMessages(['photos' => 'Maximum eight repair photos.']);
                    }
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

            Action::make('flagUncertain')
                ->label('Uncertain outcome')
                ->icon('heroicon-o-exclamation-triangle')
                ->color('warning')
                ->visible(fn (RepairJob $record) => auth()->user()?->hasAnyRole(['super_admin', 'admin', 'store_manager', 'technician'])
                    && ! $record->outcomeWasAcknowledged()
                    && ! in_array($record->status, [RepairStatus::Approved, RepairStatus::InProgress, RepairStatus::Ready, RepairStatus::Delivered, RepairStatus::Completed], true))
                ->schema([
                    Select::make('outcome_uncertain')
                        ->label('Outcome')
                        ->options(['1' => 'Uncertain — warn the customer before approval', '0' => 'Clear the uncertain-outcome flag'])
                        ->default('1')
                        ->required(),
                    Textarea::make('uncertain_reason')
                        ->label('Why is the outcome uncertain?')
                        ->rows(3)
                        ->maxLength(1000)
                        ->required(fn (Get $get) => $get('outcome_uncertain') === '1'),
                ])
                ->action(function (RepairJob $record, array $data): void {
                    try {
                        if (($data['outcome_uncertain'] ?? '0') === '1') {
                            app(RepairService::class)->flagUncertain($record, (string) $data['uncertain_reason'], auth()->user());
                            Notification::make()->success()->title('Customer will see the uncertain-outcome warning')->send();
                        } else {
                            app(RepairService::class)->clearUncertain($record, auth()->user());
                            Notification::make()->success()->title('Uncertain-outcome flag cleared')->send();
                        }
                    } catch (ValidationException $exception) {
                        Notification::make()->danger()->title('Not changed')->body(collect($exception->errors())->flatten()->first())->send();
                    }
                }),

            Action::make('approveForCustomer')
                ->label('Approve (customer present)')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->visible(fn (RepairJob $record) => auth()->user()?->hasAnyRole(['super_admin', 'admin', 'store_manager', 'technician'])
                    && $record->status === RepairStatus::QuoteSent)
                ->schema([
                    Select::make('channel')
                        ->label('How did the customer approve?')
                        ->options(['shop' => 'At the shop', 'phone' => 'On the phone'])
                        ->required(),
                    Checkbox::make('ack')
                        ->label('Customer was told the outcome is uncertain')
                        ->visible(fn (RepairJob $record) => $record->isOutcomeUncertain())
                        ->required(fn (RepairJob $record) => $record->isOutcomeUncertain()),
                ])
                ->action(function (RepairJob $record, array $data): void {
                    try {
                        app(RepairService::class)->approveQuote($record, (string) $data['channel'], null, auth()->user(), (bool) ($data['ack'] ?? false));
                        Notification::make()->success()->title('Approval recorded')->send();
                    } catch (ValidationException $exception) {
                        Notification::make()->danger()->title('Approval not recorded')->body(collect($exception->errors())->flatten()->first())->send();
                    }
                }),

            Action::make('recordIntake')
                ->label('Intake record')
                ->icon('heroicon-o-clipboard-document-check')
                ->color('gray')
                ->visible(fn (RepairJob $record) => auth()->user()?->can('repair.update')
                    && $record->intakes()->where('stage', 'intake')->doesntExist())
                ->url(fn (RepairJob $record) => route('staff.devices.record', [$record->code, 'intake']))
                ->openUrlInNewTab(),

            Action::make('recordHandover')
                ->label('Handover record')
                ->icon('heroicon-o-arrow-left-on-rectangle')
                ->color('gray')
                ->visible(fn (RepairJob $record) => auth()->user()?->can('repair.update')
                    && in_array($record->status, [RepairStatus::Ready, RepairStatus::Delivered], true)
                    && $record->intakes()->where('stage', 'handover')->doesntExist())
                ->url(fn (RepairJob $record) => route('staff.devices.record', [$record->code, 'handover']))
                ->openUrlInNewTab(),

            Action::make('authoriseReturn')->label('Authorise extra payment return')
                ->visible(fn () => app(StaffAuthorityService::class)->limitFor(auth()->user(), 'refund') > 0)
                ->modalDescription('Verify the separate payment first. This records authority for finance and does not transfer funds or refund a repair charge.')
                ->schema([
                    Select::make('kind')->options(['duplicate' => 'Duplicate payment', 'wrong' => 'Wrong payment', 'unused_advance' => 'Unused advance'])->required(),
                    TextInput::make('reference')->label('Separate payment reference')->maxLength(120)->required(),
                    TextInput::make('amount')->label('Amount (₹)')->numeric()->minValue(0.01)->required(),
                    Textarea::make('reason')->maxLength(500)->required(),
                ])->action(fn (RepairJob $record, array $data) => app(StaffAuthorityService::class)->authoriseReturn($record, $data['kind'], $data['reference'], (int) round($data['amount'] * 100), $data['reason'], auth()->user())),

            Action::make('waiveCharge')
                ->label('Waive charge')
                ->icon('heroicon-o-scissors')
                ->color('gray')
                ->visible(function (RepairJob $record) {
                    $authority = app(StaffAuthorityService::class);

                    return auth()->user()?->can('repair.update')
                        && $authority->limitFor(auth()->user(), StaffAuthorityService::WAIVE) > 0
                        && ! in_array($record->status, [RepairStatus::Cancelled, RepairStatus::Rejected], true)
                        && $record->invoiceTotal() > 0;
                })
                ->schema([
                    TextInput::make('amount')
                        ->label('Amount to waive (₹)')
                        ->numeric()
                        ->minValue(1)
                        ->required()
                        ->helperText(fn () => 'Your limit: '.money(app(StaffAuthorityService::class)->limitFor(auth()->user(), StaffAuthorityService::WAIVE)).'.'),
                    Textarea::make('reason')
                        ->label('Reason for this exception')
                        ->required()
                        ->maxLength(1000),
                ])
                ->action(function (RepairJob $record, array $data): void {
                    try {
                        app(StaffAuthorityService::class)->waiveRepairCharge(
                            $record, (int) round(((float) $data['amount']) * 100), (string) $data['reason'], auth()->user(),
                        );
                        Notification::make()->success()->title('Charge waived')->send();
                    } catch (ValidationException $exception) {
                        Notification::make()->danger()->title('Not waived')->body(collect($exception->errors())->flatten()->first())->send();
                    }
                }),

            Action::make('sendAbandonmentNotice')
                ->label('Send abandonment notice')
                ->icon('heroicon-o-envelope-open')
                ->color('warning')
                ->requiresConfirmation()
                ->modalDescription('Sends the written notice to the customer email and opens a call task. Only after six months with three reminders.')
                ->visible(function (RepairJob $record) {
                    $service = app(UnclaimedDeviceService::class);

                    return auth()->user()?->hasAnyRole(['admin', 'super_admin', 'store_manager']) && $service->processEnabled()
                        && $record->status === RepairStatus::Ready
                        && $record->abandonment_notice_at === null
                        && $record->ready_at !== null
                        && $record->ready_at->copy()->addMonthsNoOverflow(6)->isPast()
                        && $record->unclaimed_reminders_sent >= 3;
                })
                ->action(function (RepairJob $record): void {
                    try {
                        app(UnclaimedDeviceService::class)->sendAbandonmentNotice($record, auth()->user());
                        Notification::make()->success()->title('Abandonment notice sent')->send();
                    } catch (ValidationException $exception) {
                        Notification::make()->danger()->title('Notice not sent')->body(collect($exception->errors())->flatten()->first())->send();
                    }
                }),

            Action::make('markAbandoned')
                ->label('Mark abandoned')
                ->icon('heroicon-o-trash')
                ->color('danger')
                ->visible(fn (RepairJob $record) => auth()->user()?->hasAnyRole(['super_admin', 'admin'])
                    && $record->abandoned_at === null
                    && $record->abandonment_notice_at !== null
                    && $record->abandonment_notice_at->copy()->addDays(30)->isPast())
                ->schema([
                    Textarea::make('reason')
                        ->label('Reason and where the device went')
                        ->required()
                        ->maxLength(1000),
                ])
                ->action(function (RepairJob $record, array $data): void {
                    try {
                        app(UnclaimedDeviceService::class)->markAbandoned($record, (string) $data['reason'], auth()->user());
                        Notification::make()->success()->title('Device marked abandoned')->send();
                    } catch (ValidationException $exception) {
                        Notification::make()->danger()->title('Not changed')->body(collect($exception->errors())->flatten()->first())->send();
                    }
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
