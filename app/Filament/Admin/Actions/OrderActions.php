<?php

namespace App\Filament\Admin\Actions;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\ProductUnit;
use App\Services\OrderRefunds;
use App\Services\OrderService;
use App\Services\StaffAuthorityService;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderActions
{
    /**
     * @return array<int, Action>
     */
    public static function make(): array
    {
        return [
            ...self::transitions(),
            Action::make('inspectReturn')
                ->label('Inspect return')
                ->visible(fn (Order $record) => Gate::allows('order.refund') && $record->status === OrderStatus::ReturnReceived)
                ->schema(function (Order $record) {
                    $fields = [];
                    foreach ($record->items as $item) {
                        $fields[] = TextInput::make("inspection.{$item->id}.passed")->label($item->title.' — quantity passed')
                            ->integer()->required()->minValue(0)->maxValue($item->qty);
                        $serials = ProductUnit::where('order_id', $record->id)->where('product_id', $item->product_id)
                            ->where('status', 'sold')->pluck('serial_no', 'id');
                        if ($serials->isNotEmpty()) {
                            $fields[] = Select::make("inspection.{$item->id}.unit_ids")->multiple()
                                ->label($item->title.' — serials passed')->options($serials);
                        }
                    }

                    return $fields;
                })
                ->action(function (Order $record, array $data) {
                    Gate::authorize('order.refund');
                    app(OrderService::class)->inspectReturn($record, $data['inspection'] ?? [], auth()->user());
                }),
            Action::make('ship')
                ->label('Ship')
                ->icon('heroicon-o-truck')
                ->color('info')
                ->visible(fn (Order $record) => Gate::allows('order.ship') && $record->status->canTransitionTo(OrderStatus::Shipped))
                ->schema([
                    TextInput::make('courier')->label('Courier')->maxLength(80)->required(),
                    TextInput::make('tracking_no')->label('Tracking number')->maxLength(80)->required(),
                ])
                ->action(function (Order $record, array $data) {
                    try {
                        Gate::authorize('order.ship');
                        DB::transaction(function () use ($record, $data) {
                            $record->update(['courier' => $data['courier'], 'tracking_no' => $data['tracking_no']]);
                            app(OrderService::class)->transition($record, OrderStatus::Shipped, auth()->user(), 'Shipped via '.$data['courier']);
                        });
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
                ->visible(fn (Order $record) => Gate::allows('order.refund') && in_array($record->payment_status->value, ['paid', 'partially_refunded'], true)
                    && app(StaffAuthorityService::class)->limitFor(auth()->user(), 'refund') > 0 && app(OrderRefunds::class)->captured($record) !== null)
                ->schema([
                    Hidden::make('request_key')->default(fn () => (string) Str::uuid())->required()->rules(['uuid']),
                    TextInput::make('amount')->label('Refund amount (paise)')->default(fn (Order $record) => app(OrderRefunds::class)->available($record))->required()->integer()->minValue(1),
                    TextInput::make('reason')->required()->maxLength(255),
                ])
                ->action(function (Order $record, array $data) {
                    Gate::authorize('order.refund');
                    try {
                        app(StaffAuthorityService::class)->assert(
                            auth()->user(),
                            StaffAuthorityService::REFUND,
                            (int) $data['amount'],
                            (string) $data['reason'],
                        );
                        app(OrderService::class)->refund($record, (int) $data['amount'], $data['request_key'], $data['reason']);
                        Notification::make()->success()->title('Refund initiated')->send();
                    } catch (ValidationException $exception) {
                        Notification::make()->danger()->title('Refund failed')->body(collect($exception->errors())->flatten()->first())->send();
                    }
                }),
        ];
    }

    /** @return list<Action> */
    private static function transitions(): array
    {
        $actions = [];
        foreach ([
            [OrderStatus::Confirmed, 'Confirm order'], [OrderStatus::Packed, 'Pack order'],
            [OrderStatus::Delivered, 'Mark delivered'], [OrderStatus::Cancelled, 'Cancel order'],
            [OrderStatus::ReturnRequested, 'Request return'], [OrderStatus::ReturnApproved, 'Approve return'],
            [OrderStatus::Delivered, 'Reject return'], [OrderStatus::ReturnReceived, 'Receive return'],
        ] as [$next, $label]) {
            $reject = $label === 'Reject return';
            $permission = $reject || in_array($next, [OrderStatus::ReturnRequested, OrderStatus::ReturnApproved, OrderStatus::ReturnReceived], true)
                ? 'order.refund' : 'order.ship';
            $actions[] = Action::make($reject ? 'rejectReturn' : $next->value)->label($label)->requiresConfirmation()
                ->visible(fn (Order $record) => Gate::allows($permission) && $record->canTransitionTo($next)
                    && ($next !== OrderStatus::Delivered || $reject === ($record->status === OrderStatus::ReturnRequested)))
                ->action(function (Order $record) use ($permission, $next, $label) {
                    Gate::authorize($permission);
                    app(OrderService::class)->transition($record, $next, auth()->user(), $label);
                });
        }

        return $actions;
    }
}
