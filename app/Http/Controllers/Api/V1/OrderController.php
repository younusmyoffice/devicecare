<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\CartService;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function store(Request $request, CartService $carts, OrderService $orders): JsonResponse
    {
        $data = $request->validate([
            'payment_method' => ['required', 'string', 'in:razorpay,cashfree,cod'],
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_phone' => ['required', 'string', 'max:20'],
            'customer_email' => ['nullable', 'email', 'max:190'],
            'gstin' => ['nullable', 'string', 'max:20'],
            'delivery_type' => ['nullable', 'string', 'in:shipping,store_pickup'],
            'shipping_address' => ['required', 'array'],
            'shipping_address.line1' => ['required', 'string', 'max:190'],
            'shipping_address.line2' => ['nullable', 'string', 'max:190'],
            'shipping_address.city' => ['required', 'string', 'max:80'],
            'shipping_address.state' => ['required', 'string', 'max:80'],
            'shipping_address.pincode' => ['required', 'digits:6'],
            'shipping_address.phone' => ['required', 'string', 'max:20'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $user = $request->user();
        $cart = $carts->userCart($user);

        if ($cart->items()->count() === 0) {
            throw ValidationException::withMessages(['cart' => 'Your cart is empty.']);
        }

        $order = $orders->place($user, $cart, [
            'payment_method' => $data['payment_method'],
            'customer_name' => $data['customer_name'],
            'customer_phone' => $data['customer_phone'],
            'customer_email' => $data['customer_email'] ?? null,
            'gstin' => $data['gstin'] ?? null,
            'delivery_type' => $data['delivery_type'] ?? 'shipping',
            'shipping_address' => $data['shipping_address'],
            'billing_address' => $data['shipping_address'],
            'notes' => $data['notes'] ?? null,
        ]);

        $payment = null;

        if ($data['payment_method'] !== 'cod') {
            $gatewayOrder = $orders->createOnlinePayment($order, $data['payment_method']);
            $order->refresh();

            $payment = [
                'gateway' => $order->payment_gateway,
                'order_id' => $gatewayOrder['id'],
                'amount' => ['paise' => $order->total, 'formatted' => money($order->total)],
                'currency' => $gatewayOrder['currency'] ?? 'INR',
                'key' => $gatewayOrder['key'] ?? null,
                'payment_session_id' => $gatewayOrder['payment_session_id'] ?? null,
            ];
        }

        return response()->json([
            'data' => new OrderResource($order->load('items')),
            'payment' => $payment,
        ], 201);
    }

    public function requestReturn(Request $request, Order $order, OrderService $orders): OrderResource
    {
        Gate::authorize('own', $order);

        return new OrderResource($orders->transition($order, OrderStatus::ReturnRequested, $request->user(), 'Return requested by customer'));
    }

    public function index(Request $request)
    {
        $orders = $request->user()->orders()->with('items')->latest('id')->paginate(20);

        return OrderResource::collection($orders);
    }

    public function show(Request $request, string $code): OrderResource
    {
        $order = Order::where('code', strtoupper($code))->with('items')->firstOrFail();

        Gate::authorize('own', $order);

        return new OrderResource($order);
    }
}
