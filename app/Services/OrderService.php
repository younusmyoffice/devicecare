<?php

namespace App\Services;

use App\Contracts\PaymentGateway;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Events\OrderStatusChanged;
use App\Models\Cart;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\ProductUnit;
use App\Models\User;
use App\Support\CodeGenerator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(protected CartService $carts, protected PaymentGateway $gateway) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function place(User $user, Cart $cart, array $data): Order
    {
        $cart->load('items.product');

        if ($cart->items->isEmpty()) {
            throw ValidationException::withMessages(['cart' => 'Your cart is empty.']);
        }

        foreach ($cart->items as $item) {
            if (! $item->product || $item->product->stock_qty < $item->qty) {
                throw ValidationException::withMessages([
                    'cart' => ($item->product?->title ?? 'An item').' is no longer available in that quantity.',
                ]);
            }
        }

        $totals = $this->carts->totalsFor($cart);
        $method = PaymentMethod::from($data['payment_method']);

        if ($method === PaymentMethod::Cod && $totals['total'] > (int) config('brand.cod_max_amount')) {
            throw ValidationException::withMessages([
                'payment_method' => 'Cash on delivery is available up to '.money((int) config('brand.cod_max_amount')).'.',
            ]);
        }

        return DB::transaction(function () use ($user, $cart, $data, $totals, $method) {
            $order = Order::create([
                'code' => CodeGenerator::next('ORD'),
                'user_id' => $user->id,
                'status' => OrderStatus::Placed,
                'payment_status' => PaymentStatus::Pending,
                'payment_method' => $method,
                'subtotal' => $totals['subtotal'],
                'discount' => $totals['discount'] + $totals['points_discount'],
                'shipping' => $totals['shipping'],
                'tax' => $totals['tax'],
                'total' => $totals['total'],
                'coupon_code' => $totals['coupon']?->code,
                'shipping_address' => $data['shipping_address'],
                'billing_address' => $data['billing_address'] ?? $data['shipping_address'],
                'customer_name' => $data['customer_name'] ?? $user->name,
                'customer_phone' => $data['customer_phone'] ?? $user->phone,
                'customer_email' => $data['customer_email'] ?? $user->email,
                'gstin' => $data['gstin'] ?? $user->gstin,
                'delivery_type' => $data['delivery_type'] ?? 'shipping',
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($cart->items as $item) {
                $unit = ProductUnit::where('product_id', $item->product_id)
                    ->where('status', 'available')
                    ->first();

                if ($unit) {
                    $unit->update(['status' => 'reserved', 'order_id' => $order->id]);
                }

                $order->items()->create([
                    'product_id' => $item->product_id,
                    'product_unit_id' => $unit?->id,
                    'title' => $item->product->title,
                    'price' => $item->price,
                    'qty' => $item->qty,
                    'tax' => (int) round($item->lineTotal() * 18 / 118),
                    'total' => $item->lineTotal(),
                ]);

                $item->product->decrement('stock_qty', $item->qty);
            }

            if ($totals['coupon']) {
                Coupon::whereKey($totals['coupon']->id)->increment('used_count');
            }

            if ($totals['points_used'] > 0) {
                $user->decrement('reward_points', $totals['points_used']);
                $user->rewardTransactions()->create([
                    'points' => -$totals['points_used'],
                    'type' => 'redeemed',
                    'reason' => 'Redeemed on order '.$order->code,
                    'reference_type' => Order::class,
                    'reference_id' => $order->id,
                ]);
                session()->forget('redeem_points');
            }

            $cart->items()->delete();
            $cart->update(['coupon_code' => null]);

            $order->payments()->create([
                'gateway' => $method === PaymentMethod::Razorpay ? 'razorpay' : $method->value,
                'amount' => $order->total,
                'method' => $method->value,
                'status' => PaymentStatus::Pending,
            ]);

            event(new OrderStatusChanged($order, OrderStatus::Placed, OrderStatus::Placed, $user, 'Order placed'));

            return $order->fresh(['items']);
        });
    }

    /**
     * @return array{id: string, amount: int, currency: string, key?: string}
     */
    public function createOnlinePayment(Order $order): array
    {
        $gatewayOrder = $this->gateway->createOrder($order->total, $order->code, ['order' => $order->code]);

        $order->update(['razorpay_order_id' => $gatewayOrder['id']]);

        return $gatewayOrder;
    }

    /**
     * Idempotently mark an order as paid after a verified gateway callback.
     */
    public function markPaid(Order $order, ?string $gatewayPaymentId = null, array $raw = []): Order
    {
        if ($order->payment_status === PaymentStatus::Paid) {
            return $order;
        }

        return DB::transaction(function () use ($order, $gatewayPaymentId, $raw) {
            $order->update([
                'payment_status' => PaymentStatus::Paid,
                'razorpay_payment_id' => $gatewayPaymentId,
                'paid_at' => now(),
            ]);

            $payment = $order->payments()->latest('id')->first();
            $payment?->update([
                'gateway_id' => $gatewayPaymentId,
                'status' => PaymentStatus::Paid,
                'raw' => $raw,
            ]);

            if ($order->status === OrderStatus::Placed) {
                $this->transition($order, OrderStatus::Confirmed, null, 'Payment received');
            }

            return $order->fresh();
        });
    }

    public function transition(Order $order, OrderStatus $next, ?User $actor = null, ?string $note = null): Order
    {
        if ($order->status === $next) {
            return $order;
        }

        if (! $order->status->canTransitionTo($next)) {
            throw ValidationException::withMessages([
                'status' => "Cannot change order status from {$order->status->label()} to {$next->label()}.",
            ]);
        }

        $from = $order->status;

        $order->update(array_filter([
            'status' => $next,
            'shipped_at' => $next === OrderStatus::Shipped ? now() : null,
            'delivered_at' => $next === OrderStatus::Delivered ? now() : null,
            'cancelled_at' => $next === OrderStatus::Cancelled ? now() : null,
        ], fn ($value) => $value !== null));

        if ($next === OrderStatus::Delivered) {
            $order->items()->whereNotNull('product_unit_id')->get()->each(function ($item) {
                ProductUnit::whereKey($item->product_unit_id)->update(['status' => 'sold']);
            });

            if ($order->isCod()) {
                $order->update(['payment_status' => PaymentStatus::Paid, 'paid_at' => now()]);
            }
        }

        if ($next === OrderStatus::Cancelled) {
            $this->restoreStock($order);
        }

        event(new OrderStatusChanged($order->fresh(), $from, $next, $actor, $note));

        return $order->fresh();
    }

    public function refund(Order $order, ?int $amountPaise = null): Order
    {
        $amount = $amountPaise ?? $order->total;

        if (! $order->razorpay_payment_id) {
            throw ValidationException::withMessages(['refund' => 'This order has no captured online payment to refund.']);
        }

        $refund = $this->gateway->refund($order->razorpay_payment_id, $amount, ['order' => $order->code]);

        $order->payments()->create([
            'gateway' => 'razorpay',
            'gateway_id' => $refund['id'],
            'amount' => $amount,
            'method' => 'refund',
            'status' => PaymentStatus::Refunded,
            'raw' => $refund,
        ]);

        $order->update(['payment_status' => PaymentStatus::Refunded]);

        if ($order->status === OrderStatus::Returned) {
            $this->transition($order, OrderStatus::Refunded, null, 'Refund processed');
        }

        return $order->fresh();
    }

    protected function restoreStock(Order $order): void
    {
        foreach ($order->items as $item) {
            $item->product?->increment('stock_qty', $item->qty);

            ProductUnit::where('order_id', $order->id)->update(['status' => 'available', 'order_id' => null]);
        }
    }
}
