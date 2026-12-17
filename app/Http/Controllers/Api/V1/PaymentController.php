<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use App\Services\Payments\PaymentManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class PaymentController extends Controller
{
    public function create(Request $request, string $code, OrderService $orders, PaymentManager $gateways): JsonResponse
    {
        abort_unless($gateways->checkoutAvailable(), 403);
        $data = $request->validate(['gateway' => ['nullable', 'string', 'in:razorpay,cashfree']]);

        $order = $this->findOrder($request, $code);

        if ($order->payment_status->value === 'paid') {
            throw ValidationException::withMessages(['order' => 'This order is already paid.']);
        }

        $gateway = $data['gateway'] ?? null;

        if ($gateway && ! in_array($gateway, $gateways->active(), true)) {
            throw ValidationException::withMessages(['gateway' => 'That payment method is not available.']);
        }

        $gatewayOrder = $orders->createOnlinePayment($order, $gateway);
        $order->refresh();

        return response()->json([
            'data' => [
                'gateway' => $order->payment_gateway,
                'gateway_order_id' => $gatewayOrder['id'],
                'amount' => $order->total,
                'currency' => $gatewayOrder['currency'] ?? 'INR',
                'key' => $gatewayOrder['key'] ?? null,
                'payment_session_id' => $gatewayOrder['payment_session_id'] ?? null,
            ],
        ]);
    }

    public function verify(Request $request, string $code, OrderService $orders, PaymentManager $gateways): JsonResponse
    {
        abort_unless($gateways->checkoutAvailable(), 403);
        $data = $request->validate([
            'gateway' => ['required', 'string', 'in:razorpay,cashfree'],
            'gateway_payment_id' => ['required', 'string', 'max:191'],
            'signature' => ['nullable', 'string', 'max:500'],
        ]);

        $order = $this->findOrder($request, $code);
        $gateway = $gateways->gateway($data['gateway']);

        if ($order->payment_status->value === 'paid') {
            return response()->json(['data' => ['status' => 'paid', 'order_code' => $order->code]]);
        }

        $reference = (string) ($order->gateway_order_id ?: $order->razorpay_order_id);
        $expectedGateway = $order->payment_gateway ?: $order->payment_method->value;
        $valid = $reference !== '' && $expectedGateway === $data['gateway'];
        if ($valid && ! $gateway->isFake()) {
            if ($data['gateway'] === 'razorpay') {
                $valid = $gateway->verifySignature([
                    'razorpay_order_id' => $reference,
                    'razorpay_payment_id' => $data['gateway_payment_id'],
                ], (string) ($data['signature'] ?? ''));
            }
            if ($valid) {
                $capture = $gateway->fetchPayment($reference, $data['gateway_payment_id']);
                $valid = $capture['status'] === 'captured' && $capture['amount'] === $order->total
                    && ($capture['order_id'] ?? null) === $reference && $capture['id'] === $data['gateway_payment_id'];
            }
        }

        if (! $valid) {
            throw ValidationException::withMessages(['payment' => 'Payment could not be verified.']);
        }

        $orders->markPaid($order, $data['gateway_payment_id'], ['source' => 'api', 'gateway' => $data['gateway']]);

        return response()->json(['data' => ['status' => 'paid', 'order_code' => $order->code]]);
    }

    private function findOrder(Request $request, string $code): Order
    {
        $order = Order::where('code', strtoupper($code))->firstOrFail();

        Gate::authorize('own', $order);

        return $order;
    }
}
