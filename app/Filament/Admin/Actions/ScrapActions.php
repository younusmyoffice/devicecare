<?php

namespace App\Filament\Admin\Actions;

use App\Enums\CertificateType;
use App\Enums\PayoutMethod;
use App\Enums\ScrapStatus;
use App\Models\ScrapPickup;
use App\Models\User;
use App\Services\CertificateService;
use App\Services\ScrapService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Illuminate\Validation\ValidationException;

class ScrapActions
{
    /**
     * @return array<int, Action>
     */
    public static function make(): array
    {
        return [
            Action::make('weighAndPay')
                ->label('Weigh & pay')
                ->icon('heroicon-o-scale')
                ->color('success')
                ->visible(fn (ScrapPickup $record) => in_array($record->status, [ScrapStatus::Requested, ScrapStatus::Scheduled, ScrapStatus::AgentAssigned, ScrapStatus::Collected], true))
                ->schema(fn (ScrapPickup $record) => [
                    ...$record->loadMissing('items.scrapItem')->items->map(fn ($item) => TextInput::make('qty.'.$item->id)
                        ->label(($item->scrapItem?->name ?? 'Item').' — '.$item->scrapItem?->unit)
                        ->numeric()
                        ->minValue(0)
                        ->default((float) ($item->qty_actual ?? $item->qty_estimated))
                        ->required())->all(),
                    Select::make('method')
                        ->label('Payout method')
                        ->options(collect(PayoutMethod::cases())->mapWithKeys(fn (PayoutMethod $method) => [$method->value => $method->label()]))
                        ->default(PayoutMethod::Upi->value)
                        ->required(),
                    TextInput::make('reference')->label('UPI / cheque reference')->maxLength(120),
                ])
                ->action(function (ScrapPickup $record, array $data) {
                    try {
                        $weighed = [];

                        foreach ($data['qty'] ?? [] as $itemId => $qty) {
                            $weighed[(int) $itemId] = ['qty' => (float) $qty];
                        }

                        $service = app(ScrapService::class);
                        $service->recordWeighing($record->fresh('items'), $weighed, auth()->user());
                        $service->pay($record->fresh(), PayoutMethod::from($data['method']), $data['reference'] ?? null, auth()->user());

                        Notification::make()->success()->title('Pickup weighed and paid')->send();
                    } catch (ValidationException $exception) {
                        Notification::make()->danger()->title('Payout failed')->body(collect($exception->errors())->flatten()->first())->send();
                    }
                }),

            Action::make('assignAgent')
                ->label('Assign agent')
                ->icon('heroicon-o-user-plus')
                ->color('info')
                ->visible(fn (ScrapPickup $record) => $record->agent_id === null && ! in_array($record->status, [ScrapStatus::Paid, ScrapStatus::Cancelled], true))
                ->schema([
                    Select::make('agent_id')
                        ->label('Pickup agent')
                        ->options(fn () => User::role('pickup_agent')->orderBy('name')->pluck('name', 'id'))
                        ->searchable()
                        ->required(),
                ])
                ->action(function (ScrapPickup $record, array $data) {
                    app(ScrapService::class)->assignAgent($record, User::findOrFail($data['agent_id']));
                    Notification::make()->success()->title('Agent assigned')->send();
                }),

            Action::make('issueCertificate')
                ->label('Certificate')
                ->icon('heroicon-o-document-check')
                ->color('success')
                ->visible(fn (ScrapPickup $record) => $record->status === ScrapStatus::Paid)
                ->action(function (ScrapPickup $record) {
                    $certificate = app(CertificateService::class)->issue($record, CertificateType::Recycling, [], (float) $record->weight_total);
                    Notification::make()->success()->title('Certificate '.$certificate->number.' issued')->send();
                }),
        ];
    }
}
