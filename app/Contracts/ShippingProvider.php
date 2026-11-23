<?php

namespace App\Contracts;

use App\Models\Order;

interface ShippingProvider
{
    /**
     * @return array{awb: string, courier: string, tracking_url: string}
     */
    public function createShipment(Order $order): array;

    /**
     * @return array{status: string, checkpoints: array<int, array<string, string>>}
     */
    public function track(string $awb): array;
}
