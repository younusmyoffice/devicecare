<?php

namespace App\Listeners;

use App\Events\OrderStatusChanged;
use Illuminate\Support\Facades\Log;

class RecordOrderStatusLog
{
    public function handle(OrderStatusChanged $event): void
    {
        Log::info('Order status changed', [
            'order' => $event->order->code,
            'from' => $event->from->value,
            'to' => $event->to->value,
            'note' => $event->note,
            'by' => $event->actor?->id,
        ]);
    }
}
