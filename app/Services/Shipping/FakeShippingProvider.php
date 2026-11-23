<?php

namespace App\Services\Shipping;

use App\Contracts\ShippingProvider;
use App\Models\Order;
use Illuminate\Support\Str;

class FakeShippingProvider implements ShippingProvider
{
    public function createShipment(Order $order): array
    {
        $awb = 'AWB'.Str::upper(Str::random(10));

        return [
            'awb' => $awb,
            'courier' => 'Delhivery (test)',
            'tracking_url' => 'https://shiprocket.co/tracking/'.$awb,
        ];
    }

    public function track(string $awb): array
    {
        return [
            'status' => 'In Transit',
            'checkpoints' => [
                ['date' => now()->subDays(2)->toDateTimeString(), 'status' => 'Picked up'],
                ['date' => now()->subDay()->toDateTimeString(), 'status' => 'In transit to destination hub'],
            ],
        ];
    }
}
