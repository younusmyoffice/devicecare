<?php

namespace App\Filament\Admin\Actions;

use App\Enums\BuybackStatus;
use App\Enums\PayoutMethod;
use App\Models\BuybackRequest;
use App\Services\BuybackIdentity;
use App\Services\BuybackService;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class BuybackActions
{
    /**
     * @return array<int, Action>
     */
    public static function make(): array
    {
        return [
            Action::make('uploadIdentity')->label('Upload ID proof')
                ->visible(fn (BuybackRequest $record) => auth()->user()?->can('identity', $record))
                ->schema([FileUpload::make('proof')->required()->storeFiles(false)
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'application/pdf'])->maxSize(4096)])
                ->action(function (BuybackRequest $record, array $data) {
                    Gate::authorize('identity', $record);
                    validator($data, ['proof' => 'required|file|mimes:jpg,jpeg,png,pdf|max:4096'])->validate();
                    app(BuybackIdentity::class)->put($record, $data['proof']);
                }),
            Action::make('downloadIdentity')->label('View ID proof')
                ->visible(fn (BuybackRequest $record) => $record->id_proof_path && auth()->user()?->can('identity', $record))
                ->url(fn (BuybackRequest $record) => route('buyback.identity.download', $record)),
            Action::make('recordInspection')
                ->label('Final offer')
                ->icon('heroicon-o-clipboard-document-check')
                ->color('warning')
                ->visible(fn (BuybackRequest $record) => ! in_array($record->status, [BuybackStatus::Paid, BuybackStatus::Cancelled, BuybackStatus::Rejected], true))
                ->schema([
                    TextInput::make('final_price')
                        ->label('Final offer (₹)')
                        ->numeric()
                        ->minValue(0)
                        ->required()
                        ->default(fn (BuybackRequest $record) => $record->final_price ? $record->final_price / 100 : $record->estimated_price / 100),
                    Textarea::make('notes')->label('Inspection notes')->rows(3)->maxLength(2000),
                ])
                ->action(function (BuybackRequest $record, array $data) {
                    try {
                        app(BuybackService::class)->submitInspection(
                            $record,
                            (int) round($data['final_price'] * 100),
                            $record->inspection_checklist ?? [],
                            $data['notes'] ?? null
                        );
                        Notification::make()->success()->title('Final offer recorded')->send();
                    } catch (ValidationException $exception) {
                        Notification::make()->danger()->title('Offer not saved')->body(collect($exception->errors())->flatten()->first())->send();
                    }
                }),

            Action::make('recordPayout')
                ->label('Payout')
                ->icon('heroicon-o-banknotes')
                ->color('success')
                ->visible(fn (BuybackRequest $record) => in_array($record->status, [BuybackStatus::Accepted, BuybackStatus::OfferFinal], true))
                ->schema([
                    Select::make('method')
                        ->options(collect(PayoutMethod::cases())->mapWithKeys(fn (PayoutMethod $method) => [$method->value => $method->label()]))
                        ->default(PayoutMethod::Upi->value)
                        ->required(),
                    TextInput::make('reference')->label('UPI / cheque reference')->maxLength(120),
                ])
                ->action(function (BuybackRequest $record, array $data) {
                    try {
                        app(BuybackService::class)->pay($record, PayoutMethod::from($data['method']), $data['reference'] ?? null, auth()->user());
                        Notification::make()->success()->title('Payout recorded')->send();
                    } catch (ValidationException $exception) {
                        Notification::make()->danger()->title('Payout failed')->body(collect($exception->errors())->flatten()->first())->send();
                    }
                }),
        ];
    }
}
