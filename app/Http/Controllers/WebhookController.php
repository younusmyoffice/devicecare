<?php

namespace App\Http\Controllers;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Payout;
use App\Models\RepairJob;
use App\Services\OrderRefunds;
use App\Services\OrderService;
use App\Services\Payments\CashfreePaymentGateway;
use App\Services\Payments\PaymentManager;
use App\Services\Payments\RazorpayPaymentGateway;
use App\Services\Payouts\PayoutManager;
use App\Services\Payouts\PayoutService;
use App\Services\RepairService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WebhookController extends Controller
{
    public function razorpay(Request $request, OrderService $orders): JsonResponse
    {
        $body = $request->getContent();
        $signature = (string) $request->header('X-Razorpay-Signature', '');

        if (! app(PaymentManager::class)->isFakeMode()) {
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
            $entity = $payload['payload']['payment']['entity'] ?? [];
            $orderId = $entity['order_id'] ?? null;

            if (empty($orderId) || empty($entity['id'])) {
                return response()->json(['ok' => true, 'ignored' => true]);
            }
            $order = Order::where('razorpay_order_id', $orderId)->orWhere('gateway_order_id', $orderId)->first();

            if ($order && (int) ($entity['amount'] ?? -1) === $order->total) {
                $orders->markPaid($order, $entity['id'] ?? null, $entity);
            }
        }

        if ($event === 'payment.failed') {
            $entity = $payload['payload']['payment']['entity'] ?? [];
            $order = Order::where('razorpay_order_id', $entity['order_id'] ?? '')->orWhere('gateway_order_id', $entity['order_id'] ?? '')->first();

            if ($order && $order->payment_status === PaymentStatus::Pending) {
                $order->payments()->whereIn('status', ['pending', 'failed'])->where('method', '!=', 'refund')->latest('id')->first()?->update([
                    'gateway_id' => $entity['id'] ?? null,
                    'status' => PaymentStatus::Failed,
                    'raw' => $entity,
                ]);
            }
        }

        if (in_array($event, ['refund.created', 'refund.processed', 'refund.failed'], true)) {
            $entity = $payload['payload']['refund']['entity'] ?? [];
            $paymentId = (string) ($entity['payment_id'] ?? '');
            $order = Order::where('razorpay_payment_id', $paymentId)
                ->orWhereHas('payments', fn ($q) => $q->where('gateway', 'razorpay')->where('gateway_id', $paymentId))
                ->first();
            if ($paymentId !== '' && $order) {
                app(OrderRefunds::class)->reconcile($order, 'razorpay', (string) ($entity['id'] ?? ''),
                    (int) ($entity['amount'] ?? 0), $entity['status'] ?? substr($event, 7), $entity['notes']['refund_key'] ?? null);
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

        if (! app(PaymentManager::class)->isFakeMode()) {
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

        $gatewayOrder = (string) ($orderEntity['order_id'] ?? '');
        if ($gatewayOrder !== '' && in_array($type, ['PAYMENT_SUCCESS_WEBHOOK', 'PAYMENT_CAPTURED_WEBHOOK'], true)) {
            $repairPayment = Payment::where('payable_type', RepairJob::class)
                ->where('gateway', 'cashfree')->where('gateway_order_id', $gatewayOrder)->first();
            if ($repairPayment) {
                if (! empty($paymentEntity['cf_payment_id']) && ($paymentEntity['payment_currency'] ?? 'INR') === 'INR'
                    && in_array($paymentEntity['payment_status'] ?? 'SUCCESS', ['SUCCESS', 'PAID'], true)
                    && $repairPayment->amount === (int) round(((float) ($paymentEntity['payment_amount'] ?? -1)) * 100)) {
                    app(RepairService::class)->settleCapture($repairPayment, (string) $paymentEntity['cf_payment_id'], $paymentEntity);
                }

                return response()->json(['ok' => true]);
            }
        }

        $order = Order::where('gateway_order_id', $orderEntity['order_id'] ?? $refundEntity['order_id'] ?? $data['order_id'] ?? '')->first();

        if (! $order) {
            return response()->json(['ok' => true, 'ignored' => true]);
        }

        if (in_array($type, ['PAYMENT_SUCCESS_WEBHOOK', 'PAYMENT_CAPTURED_WEBHOOK'], true) && ! empty($paymentEntity['cf_payment_id'])
            && (int) round(((float) ($paymentEntity['payment_amount'] ?? -1)) * 100) === $order->total) {
            $orders->markPaid($order, (string) ($paymentEntity['cf_payment_id'] ?? null), $paymentEntity + ['webhook' => true]);
        }

        if ($type === 'PAYMENT_FAILED_WEBHOOK' && $order->payment_status === PaymentStatus::Pending) {
            $order->payments()->whereIn('status', ['pending', 'failed'])->where('method', '!=', 'refund')->latest('id')->first()?->update([
                'gateway_id' => $paymentEntity['cf_payment_id'] ?? null,
                'status' => PaymentStatus::Failed,
                'raw' => $paymentEntity,
            ]);
        }

        if (in_array($type, ['REFUND_STATUS_WEBHOOK', 'REFUND_PROCESSED_WEBHOOK'], true)) {
            $reference = (string) ($refundEntity['refund_id'] ?? $refundEntity['cf_refund_id'] ?? '');
            $key = preg_match('/^[a-f0-9]{32}$/i', $reference)
                ? vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split($reference, 4)) : null;
            app(OrderRefunds::class)->reconcile($order, 'cashfree', $reference,
                (int) round(((float) ($refundEntity['refund_amount'] ?? 0)) * 100),
                (string) ($refundEntity['refund_status'] ?? ''), $key);
        }

        return response()->json(['ok' => true]);
    }
}
