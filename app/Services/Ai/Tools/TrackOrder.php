<?php

namespace App\Services\Ai\Tools;

use App\Models\Order;

final class TrackOrder extends TrackRecord
{
    protected const MODEL = Order::class;

    public function name(): string
    {
        return 'track_order';
    }
}
