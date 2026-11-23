<?php

namespace App\Filament\Admin\Actions;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\OrderService;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Illuminate\Validation\ValidationException;

class OrderActions
{
    /**
     * @return array<int, Action>
     */
    public static function make(): array
    {
        return [
            Action::make('ship')
                ->label('Ship')
                ->icon('heroicon-o-truck')
                ->color('info')
                ->visible(fn (Order $record) => $record->status->canTransitionTo(OrderStatus::Shipped))
                ->schema([
                    TextInput::make('courier')->label('Courier')->maxLength(80)->required(),
                    TextInput::make('tracking_no')->label('Tracking number')->maxLength(80)->required(),
                ])
                ->action(function (Order $record, array $data) {
                    try {
                        $record->update(['courier' => $data['courier'], 'tracking_no' => $data['tracking_no']]);
                        app(OrderService::class)->transition($record, OrderStatus::Shipped, auth()->user(), 'Shipped via '.$data['courier']);
                        Notification::make()->success()->title('Order marked shipped')->send();
                    } catch (ValidationException $exception) {
                        Notification::make()->danger()->title('Could not ship')->body(collect($exception->errors())->flatten()->first())->send();
                    }
                }),

            Action::make('refund')
                ->label('Refund')
                ->icon('heroicon-o-arrow-uturn-left')
                ->color('danger')
                ->requiresConfirmation()
                ->visible(fn (Order $record) => $record->razorpay_payment_id !== null && $record->payment_status->value === 'paid')
                ->action(function (Order $record) {
                    try {
                        app(OrderService::class)->refund($record);
                        Notification::make()->success()->title('Refund initiated')->send();
                    } catch (ValidationException $exception) {
                        Notification::make()->danger()->title('Refund failed')->body(collect($exception->errors())->flatten()->first())->send();
                    }
                }),
        ];
    }
}
