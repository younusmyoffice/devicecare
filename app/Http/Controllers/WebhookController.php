<?php

namespace App\Http\Controllers;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Services\OrderService;
use App\Services\Payments\RazorpayPaymentGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WebhookController extends Controller
{
    public function razorpay(Request $request, OrderService $orders): JsonResponse
    {
        $body = $request->getContent();
        $signature = (string) $request->header('X-Razorpay-Signature', '');

        if (config('services.razorpay.driver') === 'razorpay') {
            $gateway = app(RazorpayPaymentGateway::class);

            if (! $gateway->verifyWebhook($body, $signature)) {
                Log::warning('Razorpay webhook signature mismatch');

                return response()->json(['ok' => false], 400);
            }
        }

        $payload = json_decode($body, true);

        if (! is_array($payload)) {
            return response()->json(['ok' => false, 'error' => 'Invalid payload'], 400);
        }

        $event = $payload['event'] ?? '';
        Log::info('Razorpay webhook', ['event' => $event, 'id' => $payload['payload']['payment']['entity']['id'] ?? null]);

        if (in_array($event, ['payment.captured', 'order.paid'], true)) {
            $entity = $payload['payload']['payment']['entity'] ?? $payload['payload']['order']['entity'] ?? [];
            $orderId = $entity['order_id'] ?? null;

            $order = Order::where('razorpay_order_id', $orderId)->first();

            if ($order) {
                $orders->markPaid($order, $entity['id'] ?? null, $entity);
            }
        }

        if ($event === 'payment.failed') {
            $entity = $payload['payload']['payment']['entity'] ?? [];
            $order = Order::where('razorpay_order_id', $entity['order_id'] ?? '')->first();

            if ($order && $order->payment_status !== PaymentStatus::Paid) {
                $order->payments()->latest('id')->first()?->update([
                    'gateway_id' => $entity['id'] ?? null,
                    'status' => PaymentStatus::Failed,
                    'raw' => $entity,
                ]);
            }
        }

        if ($event === 'refund.processed') {
            $entity = $payload['payload']['refund']['entity'] ?? [];
            $order = Order::where('razorpay_payment_id', $entity['payment_id'] ?? '')->first();

            if ($order && ! $order->payments()->where('gateway_id', $entity['id'] ?? '')->exists()) {
                $order->update(['payment_status' => PaymentStatus::Refunded]);
                $order->payments()->create([
                    'gateway' => 'razorpay',
                    'gateway_id' => $entity['id'] ?? null,
                    'amount' => (int) ($entity['amount'] ?? 0),
                    'method' => 'refund',
                    'status' => PaymentStatus::Refunded,
                    'raw' => $entity,
                ]);
            }
        }

        return response()->json(['ok' => true]);
    }
}
