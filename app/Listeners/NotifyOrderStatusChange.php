<?php

namespace App\Listeners;

use App\Enums\OrderStatus;
use App\Events\OrderStatusChanged;
use App\Services\NotificationService;

class NotifyOrderStatusChange
{
    public function __construct(protected NotificationService $notifications) {}

    public function handle(OrderStatusChanged $event): void
    {
        $key = match ($event->to) {
            OrderStatus::Placed => 'order_placed',
            OrderStatus::Shipped => 'order_shipped',
            OrderStatus::Delivered => 'order_delivered',
            OrderStatus::Cancelled => 'order_cancelled',
            OrderStatus::Refunded => 'order_refunded',
            default => null,
        };

        if (! $key) {
            return;
        }

        $order = $event->order;

        $this->notifications->send($key, $order->user, [
            'name' => $order->customer_name,
            'code' => $order->code,
            'status' => $event->to->label(),
            'total' => money($order->total),
            'tracking_no' => $order->tracking_no ?? '—',
            'courier' => $order->courier ?? '—',
            'order_url' => route('account.orders.show', $order->code),
        ]);
    }
}
