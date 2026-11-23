<?php

namespace App\Http\Controllers;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payout;
use App\Services\OrderService;
use App\Services\Payments\CashfreePaymentGateway;
use App\Services\Payments\RazorpayPaymentGateway;
use App\Services\Payouts\PayoutManager;
use App\Services\Payouts\PayoutService;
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

            $order = Order::where('razorpay_order_id', $orderId)->orWhere('gateway_order_id', $orderId)->first();

            if ($order) {
                $orders->markPaid($order, $entity['id'] ?? null, $entity);
            }
        }

        if ($event === 'payment.failed') {
            $entity = $payload['payload']['payment']['entity'] ?? [];
            $order = Order::where('razorpay_order_id', $entity['order_id'] ?? '')->orWhere('gateway_order_id', $entity['order_id'] ?? '')->first();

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
            $order = Order::where('razorpay_payment_id', $entity['payment_id'] ?? '')
                ->orWhereHas('payments', fn ($q) => $q->where('gateway_id', $entity['payment_id'] ?? ''))
                ->first();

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

    public function payouts(Request $request, PayoutManager $manager, PayoutService $payouts): JsonResponse
    {
        $body = $request->getContent();
        $signature = (string) ($request->header('x-webhook-signature') ?: $request->header('X-Razorpay-Signature', ''));
        $timestamp = $request->header('x-webhook-timestamp');

        if (! app()->environment('local', 'testing') && ! $manager->driver()->verifyWebhook($body, $signature, $timestamp)) {
            Log::warning('Payout webhook signature mismatch');

            return response()->json(['ok' => false], 400);
        }

        $payload = json_decode($body, true);

        if (! is_array($payload)) {
            return response()->json(['ok' => false], 400);
        }

        $transfer = $payload['data']['transfer'] ?? $payload['payload']['payout']['entity'] ?? [];
        $reference = $transfer['transferId'] ?? $transfer['reference_id'] ?? $transfer['referenceId'] ?? null;
        $gatewayId = $transfer['referenceId'] ?? $transfer['id'] ?? null;
        $status = (string) ($transfer['status'] ?? 'processing');

        $payout = Payout::where('reference', $reference)
            ->orWhere('gateway_payout_id', $gatewayId)
            ->first();

        if (! $payout) {
            return response()->json(['ok' => true, 'ignored' => true]);
        }

        $payouts->markFromWebhook($payout, $status, $gatewayId ? (string) $gatewayId : null, $payload);

        return response()->json(['ok' => true]);
    }

    public function cashfree(Request $request, OrderService $orders): JsonResponse
    {
        $body = $request->getContent();
        $signature = (string) $request->header('x-webhook-signature', '');
        $timestamp = $request->header('x-webhook-timestamp');

        if (config('services.razorpay.driver') === 'razorpay') {
            if (! app(CashfreePaymentGateway::class)->verifyWebhook($body, $signature, $timestamp)) {
                Log::warning('Cashfree webhook signature mismatch');

                return response()->json(['ok' => false], 400);
            }
        }

        $payload = json_decode($body, true);

        if (! is_array($payload)) {
            return response()->json(['ok' => false, 'error' => 'Invalid payload'], 400);
        }

        $type = (string) ($payload['type'] ?? '');
        $data = $payload['data'] ?? [];
        $orderEntity = $data['order'] ?? [];
        $paymentEntity = $data['payment'] ?? [];
        $refundEntity = $data['refund'] ?? [];

        Log::info('Cashfree webhook', ['type' => $type, 'order' => $orderEntity['order_id'] ?? null]);

        $order = Order::where('gateway_order_id', $orderEntity['order_id'] ?? $data['order_id'] ?? '')->first();

        if (! $order) {
            return response()->json(['ok' => true, 'ignored' => true]);
        }

        if (in_array($type, ['PAYMENT_SUCCESS_WEBHOOK', 'PAYMENT_CAPTURED_WEBHOOK'], true)) {
            $orders->markPaid($order, (string) ($paymentEntity['cf_payment_id'] ?? null), $paymentEntity + ['webhook' => true]);
        }

        if ($type === 'PAYMENT_FAILED_WEBHOOK' && $order->payment_status !== PaymentStatus::Paid) {
            $order->payments()->latest('id')->first()?->update([
                'gateway_id' => $paymentEntity['cf_payment_id'] ?? null,
                'status' => PaymentStatus::Failed,
                'raw' => $paymentEntity,
            ]);
        }

        if (in_array($type, ['REFUND_STATUS_WEBHOOK', 'REFUND_PROCESSED_WEBHOOK'], true)) {
            $refundId = (string) ($refundEntity['cf_refund_id'] ?? $refundEntity['refund_id'] ?? '');
            $status = strtoupper((string) ($refundEntity['refund_status'] ?? ''));

            if ($status === 'SUCCESS' && $refundId !== '' && ! $order->payments()->where('gateway_id', $refundId)->exists()) {
                $order->payments()->create([
                    'gateway' => 'cashfree',
                    'gateway_id' => $refundId,
                    'amount' => (int) round(((float) ($refundEntity['refund_amount'] ?? 0)) * 100),
                    'method' => 'refund',
                    'status' => PaymentStatus::Refunded,
                    'raw' => $refundEntity,
                ]);

                $order->update(['payment_status' => PaymentStatus::Refunded]);
            }
        }

        return response()->json(['ok' => true]);
    }
}
