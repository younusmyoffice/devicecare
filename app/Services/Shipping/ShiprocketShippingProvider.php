<?php

namespace App\Services\Shipping;

use App\Contracts\ShippingProvider;
use App\Models\Order;
use Illuminate\Support\Facades\Http;

class ShiprocketShippingProvider implements ShippingProvider
{
    public function createShipment(Order $order): array
    {
        $response = Http::withToken((string) config('services.shiprocket.token'))
            ->post('https://apiv2.shiprocket.in/v1/external/orders/create/adhoc', [
                'order_id' => $order->code,
                'order_date' => $order->created_at?->toDateString(),
                'pickup_location' => 'Primary',
                'billing_customer_name' => $order->customer_name,
                'billing_phone' => $order->customer_phone,
                'billing_address' => $order->shipping_address['line1'] ?? '',
                'billing_pincode' => $order->shipping_address['pincode'] ?? '',
                'billing_city' => $order->shipping_address['city'] ?? '',
                'billing_state' => $order->shipping_address['state'] ?? '',
                'order_items' => $order->items->map(fn ($item) => [
                    'name' => $item->title,
                    'sku' => (string) $item->product_id,
                    'units' => $item->qty,
                    'selling_price' => $item->price / 100,
                ])->all(),
                'payment_method' => $order->isCod() ? 'COD' : 'Prepaid',
                'sub_total' => $order->total / 100,
            ])->throw()->json();

        return [
            'awb' => (string) ($response['awb_code'] ?? ''),
            'courier' => (string) ($response['courier_name'] ?? 'Shiprocket'),
            'tracking_url' => 'https://shiprocket.co/tracking/'.($response['awb_code'] ?? ''),
        ];
    }

    public function track(string $awb): array
    {
        $response = Http::withToken((string) config('services.shiprocket.token'))
            ->get('https://apiv2.shiprocket.in/v1/external/courier/track/awb/'.$awb)
            ->throw()->json();

        $data = $response['tracking_data']['shipment_track_activities'] ?? [];

        return [
            'status' => (string) ($response['tracking_data']['track_status'] ?? 'unknown'),
            'checkpoints' => collect($data)->map(fn ($row) => [
                'date' => (string) ($row['date'] ?? ''),
                'status' => (string) ($row['activity'] ?? ''),
            ])->all(),
        ];
    }
}
