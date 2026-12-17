<?php

namespace App\Http\Controllers;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Payout;
use App\Models\RepairJob;
use App\Services\OrderRefunds;
use App\Services\OrderService;
use App\Services\Payouts\PayoutManager;
use App\Services\Payouts\PayoutService;
use App\Services\RepairService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class WebhookController extends Controller
{
    private function reference(mixed $value): ?string
    {
        if (! is_string($value) && ! is_int($value)) {
            return null;
        }

        $id = (string) $value;

        return $id !== '' && $id === trim($id) && strlen($id) <= 191 ? $id : null;
    }

    /** Reject fractional paise and malformed amounts instead of rounding a capture. */
    private function cashfreePaise(mixed $amount): ?int
    {
        if (! is_numeric($amount) || ! preg_match('/^(\d{1,14})(?:\.(\d{1,2}))?$/D', (string) $amount, $parts)) {
            return null;
        }

        return (int) $parts[1] * 100 + (int) str_pad($parts[2] ?? '', 2, '0');
    }

    private function matchesGateway(Order $order, string $gateway): bool
    {
        return ($order->payment_gateway ?: $order->payment_method->value) === $gateway;
    }

    public function razorpay(Request $request, OrderService $orders): JsonResponse
    {
        $payload = json_decode($request->getContent(), true, 512, JSON_BIGINT_AS_STRING);

        if (! is_array($payload)) {
            return response()->json(['ok' => false, 'error' => 'Invalid payload'], 400);
        }

        $event = $this->reference($payload['event'] ?? null);
        Log::info('Razorpay webhook', ['event' => $event, 'id' => $payload['payload']['payment']['entity']['id'] ?? null]);

        if (in_array($event, ['payment.captured', 'order.paid', 'payment.failed'], true)) {
            $entity = $payload['payload']['payment']['entity'] ?? [];
            $orderId = $this->reference($entity['order_id'] ?? null);
            $paymentId = $this->reference($entity['id'] ?? null);
            if (! $orderId || ! $paymentId) {
                return response()->json(['ok' => true, 'ignored' => true]);
            }
            $order = Order::where('razorpay_order_id', $orderId)->orWhere('gateway_order_id', $orderId)->first();
            if (! $order || ! $this->matchesGateway($order, 'razorpay')
                || ($order->gateway_order_id ?: $order->razorpay_order_id) !== $orderId) {
                return response()->json(['ok' => true, 'ignored' => true]);
            }

            if ($event === 'payment.failed') {
                $this->recordFailure($order, 'razorpay', $paymentId, $entity);
            } elseif (($entity['currency'] ?? 'INR') === 'INR' && ($entity['status'] ?? 'captured') === 'captured'
                && (string) $order->total === $this->reference($entity['amount'] ?? null)) {
                $orders->markPaid($order, $paymentId, $entity);
            }
        }

        if (in_array($event, ['refund.created', 'refund.processed', 'refund.failed'], true)) {
            $entity = $payload['payload']['refund']['entity'] ?? [];
            $paymentId = $this->reference($entity['payment_id'] ?? null);
            $refundId = $this->reference($entity['id'] ?? null);
            $amount = $this->reference($entity['amount'] ?? null);
            if (! $paymentId || ! $refundId || ! $amount || ! ctype_digit($amount) || ($entity['currency'] ?? 'INR') !== 'INR') {
                return response()->json(['ok' => true, 'ignored' => true]);
            }
            $order = Order::where('razorpay_payment_id', $paymentId)
                ->orWhereHas('payments', fn ($q) => $q->where('gateway', 'razorpay')->where('gateway_id', $paymentId))
                ->first();
            if ($order && $this->matchesGateway($order, 'razorpay')
                && (app(OrderRefunds::class)->captured($order)?->gateway_id ?? $order->razorpay_payment_id) === $paymentId) {
                app(OrderRefunds::class)->reconcile($order, 'razorpay', $refundId,
                    (int) $amount, $this->reference($entity['status'] ?? null) ?? substr($event, 7), $this->reference($entity['notes']['refund_key'] ?? null));
            }
        }

        return response()->json(['ok' => true]);
    }

    /** @param array<string, mixed> $entity */
    private function recordFailure(Order $order, string $gateway, string $id, array $entity): void
    {
        DB::transaction(function () use ($order, $gateway, $id, $entity) {
            $current = Order::lockForUpdate()->findOrFail($order->id);
            if ($current->payment_status !== PaymentStatus::Pending || ! $this->matchesGateway($current, $gateway)
                || $current->gateway_order_id !== $order->gateway_order_id) {
                return;
            }
            $current->payments()->where('gateway', $gateway)->where('status', 'pending')
                ->where('method', '!=', 'refund')->latest('id')->first()?->update([
                    'gateway_id' => $id, 'status' => PaymentStatus::Failed, 'raw' => $entity,
                ]);
        });
    }

    public function payouts(Request $request, PayoutManager $manager, PayoutService $payouts): JsonResponse
    {
        $payload = json_decode($request->getContent(), true, 512, JSON_BIGINT_AS_STRING);

        if (! is_array($payload)) {
            return response()->json(['ok' => false], 400);
        }

        $transfer = $payload['data']['transfer'] ?? $payload['payload']['payout']['entity'] ?? [];
        $reference = $this->reference($transfer['transferId'] ?? $transfer['reference_id'] ?? null);
        $gatewayId = $this->reference($transfer['referenceId'] ?? $transfer['id'] ?? null);
        $status = $this->reference($transfer['status'] ?? null);

        if ((! $reference && ! $gatewayId) || ! $status) {
            return response()->json(['ok' => true, 'ignored' => true]);
        }

        $query = Payout::where('gateway', $manager->driverName());
        $payout = ($reference ? $query->where('reference', $reference) : $query->where('gateway_payout_id', $gatewayId))->first();
        if (! $payout || ($reference && $payout->reference !== $reference)
            || (! $reference && $payout->gateway_payout_id !== $gatewayId)) {
            return response()->json(['ok' => true, 'ignored' => true]);
        }

        $payouts->markFromWebhook($payout, $status, $gatewayId, $payload);

        return response()->json(['ok' => true]);
    }

    public function cashfree(Request $request, OrderService $orders): JsonResponse
    {
        $payload = json_decode($request->getContent(), true, 512, JSON_BIGINT_AS_STRING);

        if (! is_array($payload)) {
            return response()->json(['ok' => false, 'error' => 'Invalid payload'], 400);
        }

        $type = $this->reference($payload['type'] ?? null);
        $data = $payload['data'] ?? [];
        $orderEntity = $data['order'] ?? [];
        $paymentEntity = $data['payment'] ?? [];
        $refundEntity = $data['refund'] ?? [];

        Log::info('Cashfree webhook', ['type' => $type, 'order' => $orderEntity['order_id'] ?? null]);

        $gatewayOrder = $this->reference($orderEntity['order_id'] ?? $refundEntity['order_id'] ?? $data['order_id'] ?? null);
        if (! $gatewayOrder || (isset($refundEntity['order_id']) && $this->reference($refundEntity['order_id']) !== $gatewayOrder)) {
            return response()->json(['ok' => true, 'ignored' => true]);
        }

        $capture = in_array($type, ['PAYMENT_SUCCESS_WEBHOOK', 'PAYMENT_CAPTURED_WEBHOOK'], true);
        $paymentId = $this->reference($paymentEntity['cf_payment_id'] ?? null);
        $amount = $this->cashfreePaise($paymentEntity['payment_amount'] ?? null);
        if ($capture) {
            if (! $paymentId || ! $amount || ($paymentEntity['payment_currency'] ?? 'INR') !== 'INR'
                || ! in_array($paymentEntity['payment_status'] ?? 'SUCCESS', ['SUCCESS', 'PAID'], true)) {
                return response()->json(['ok' => true, 'ignored' => true]);
            }
            $repairPayment = Payment::where('payable_type', RepairJob::class)
                ->where('gateway', 'cashfree')->where('gateway_order_id', $gatewayOrder)->first();
            if ($repairPayment) {
                if ($repairPayment->gateway_order_id === $gatewayOrder && $repairPayment->amount === $amount) {
                    app(RepairService::class)->settleCapture($repairPayment, $paymentId, $paymentEntity);
                }

                return response()->json(['ok' => true]);
            }
        }

        $order = Order::where('gateway_order_id', $gatewayOrder)->first();
        if (! $order || $order->gateway_order_id !== $gatewayOrder || ! $this->matchesGateway($order, 'cashfree')) {
            return response()->json(['ok' => true, 'ignored' => true]);
        }

        if ($capture && $amount === $order->total) {
            $orders->markPaid($order, $paymentId, $paymentEntity + ['webhook' => true]);
        }
        if ($type === 'PAYMENT_FAILED_WEBHOOK' && $paymentId) {
            $this->recordFailure($order, 'cashfree', $paymentId, $paymentEntity);
        }

        if (in_array($type, ['REFUND_STATUS_WEBHOOK', 'REFUND_PROCESSED_WEBHOOK'], true)) {
            $reference = $this->reference($refundEntity['refund_id'] ?? $refundEntity['cf_refund_id'] ?? null);
            $refundPaise = $this->cashfreePaise($refundEntity['refund_amount'] ?? null);
            if (! $reference || ! $refundPaise || ($refundEntity['refund_currency'] ?? 'INR') !== 'INR') {
                return response()->json(['ok' => true, 'ignored' => true]);
            }
            $captureId = $refundEntity['cf_payment_id'] ?? $paymentEntity['cf_payment_id'] ?? null;
            if ($captureId !== null && (! $this->reference($captureId)
                || app(OrderRefunds::class)->captured($order)?->gateway_id !== (string) $captureId)) {
                return response()->json(['ok' => true, 'ignored' => true]);
            }
            $key = preg_match('/^[a-f0-9]{32}$/i', $reference)
                ? vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split($reference, 4)) : null;
            app(OrderRefunds::class)->reconcile($order, 'cashfree', $reference,
                $refundPaise,
                $this->reference($refundEntity['refund_status'] ?? null) ?? '', $key);
        }

        return response()->json(['ok' => true]);
    }
}
