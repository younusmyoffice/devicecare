<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\TicketPriority;
use App\Events\OrderStatusChanged;
use App\Models\Cart;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\User;
use App\Services\Payments\PaymentManager;
use App\Support\CodeGenerator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(protected CartService $carts, protected PaymentManager $gateways) {}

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

        $changed = [];
        foreach ($cart->items as $item) {
            if ($item->price !== $item->product->price) {
                $item->update(['price' => $item->product->price]);
                $changed[] = $item->product->title.' ('.money($item->price).')';
            }
        }
        if ($changed) {
            throw ValidationException::withMessages(['cart' => 'Prices changed. Review the updated cart before checkout: '.implode(', ', $changed)]);
        }

        $totals = $this->carts->totalsFor($cart);
        $method = PaymentMethod::from($data['payment_method']);

        if ($method === PaymentMethod::Cod && $totals['total'] > (int) config('brand.cod_max_amount')) {
            throw ValidationException::withMessages([
                'payment_method' => 'Cash on delivery is available up to '.money((int) config('brand.cod_max_amount')).'.',
            ]);
        }

        $gatewayName = $method->isOnline()
            ? ($data['gateway'] ?? $this->gateways->default())
            : null;

        if ($gatewayName && (! $this->gateways->checkoutAvailable() || (! $this->gateways->enabled($gatewayName) && ! $this->gateways->isFakeMode()))) {
            throw ValidationException::withMessages(['payment_method' => 'That payment method is not available right now.']);
        }

        return DB::transaction(function () use ($user, $cart, $data, $totals, $method, $gatewayName) {
            // Re-check inside the transaction with atomic conditional updates, so two
            // concurrent checkouts can never oversell stock, coupons or reward points.
            foreach ($cart->items as $item) {
                $reserved = Product::whereKey($item->product_id)
                    ->where('is_active', true)
                    ->where('price', $item->price)
                    ->where('stock_qty', '>=', $item->qty)
                    ->decrement('stock_qty', $item->qty);

                if ($reserved === 0) {
                    throw ValidationException::withMessages([
                        'cart' => $item->product->title.' price or stock has changed. Please review your cart.',
                    ]);
                }
            }

            if ($totals['coupon']) {
                $claimed = Coupon::whereKey($totals['coupon']->id)
                    ->where(fn ($q) => $q->whereNull('usage_limit')->orWhereColumn('used_count', '<', 'usage_limit'))
                    ->increment('used_count');

                if ($claimed === 0) {
                    throw ValidationException::withMessages(['coupon' => 'This coupon has reached its usage limit.']);
                }
            }

            if ($totals['points_used'] > 0) {
                $redeemed = User::whereKey($user->id)
                    ->where('reward_points', '>=', $totals['points_used'])
                    ->decrement('reward_points', $totals['points_used']);

                if ($redeemed === 0) {
                    throw ValidationException::withMessages(['points' => 'Your reward points balance has changed. Please review your cart.']);
                }
            }

            $order = Order::create([
                'code' => CodeGenerator::next('ORD'),
                'user_id' => $user->id,
                'status' => OrderStatus::Placed,
                'payment_status' => PaymentStatus::Pending,
                'payment_method' => $method,
                'payment_gateway' => $gatewayName,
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
                'gstin' => gst_registered() ? ($data['gstin'] ?? $user->gstin) : null,
                'delivery_type' => $data['delivery_type'] ?? 'shipping',
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($cart->items as $item) {
                $units = ProductUnit::where('product_id', $item->product_id);
                $reservedUnits = (clone $units)->where('status', 'available')->orderBy('id')
                    ->limit($item->qty)->lockForUpdate()->pluck('id');
                if ($reservedUnits->count() < $item->qty && $units->exists()) {
                    throw ValidationException::withMessages(['cart' => $item->product->title.' has insufficient available serial numbers.']);
                }
                ProductUnit::whereKey($reservedUnits)->update(['status' => 'reserved', 'order_id' => $order->id]);

                $order->items()->create([
                    'product_id' => $item->product_id,
                    'product_unit_id' => $reservedUnits->first(),
                    'title' => $item->product->title,
                    'price' => $item->price,
                    'qty' => $item->qty,
                    'tax' => gst_registered() ? (int) round($item->lineTotal() * 18 / 118) : 0,
                    'total' => $item->lineTotal(),
                ]);
            }

            if ($totals['points_used'] > 0) {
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
                'gateway' => $gatewayName ?? $method->value,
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
    public function createOnlinePayment(Order $order, ?string $gateway = null): array
    {
        abort_unless($this->gateways->checkoutAvailable(), 403);
        $gateway = $gateway ?: ($order->payment_gateway ?: $this->gateways->default());
        $driver = $this->gateways->gateway($gateway);

        $gatewayOrder = $driver->createOrder($order->total, $order->code, [
            'order' => $order->code,
            'order_id' => $order->id,
            'user_id' => (string) $order->user_id,
            'name' => $order->customer_name,
            'phone' => $order->customer_phone,
            'email' => $order->customer_email,
            'return_url' => route('checkout.pay', $order->code),
            'notify_url' => url('/webhooks/'.$gateway),
        ]);

        $order->update([
            'payment_gateway' => $gateway,
            'gateway_order_id' => $gatewayOrder['id'],
            'razorpay_order_id' => $gateway === 'razorpay' ? $gatewayOrder['id'] : $order->razorpay_order_id,
        ]);

        $order->payments()->latest('id')->first()?->update([
            'gateway' => $gateway,
            'gateway_order_id' => $gatewayOrder['id'],
            'raw' => $gatewayOrder,
        ]);

        return $gatewayOrder + ['gateway' => $gateway];
    }

    /**
     * Idempotently mark an order as paid after a verified gateway callback.
     */
    public function markPaid(Order $order, ?string $gatewayPaymentId = null, array $raw = []): Order
    {
        return DB::transaction(function () use ($order, $gatewayPaymentId, $raw) {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            if (in_array($order->payment_status, [PaymentStatus::Paid, PaymentStatus::PartiallyRefunded, PaymentStatus::Refunded], true)) {
                return $order;
            }

            $order->update([
                'payment_status' => PaymentStatus::Paid,
                'razorpay_payment_id' => $order->payment_gateway === 'cashfree' ? $order->razorpay_payment_id : $gatewayPaymentId,
                'paid_at' => now(),
            ]);

            $payment = $order->payments()->whereIn('status', ['pending', 'failed'])->where('method', '!=', 'refund')->latest('id')->first();
            $payment ??= $order->payments()->make([
                'gateway' => $order->payment_gateway ?: $order->payment_method->value,
                'gateway_order_id' => $order->gateway_order_id ?: $order->razorpay_order_id,
                'amount' => $order->total,
                'method' => $order->payment_method->value,
            ]);
            $payment->fill([
                'gateway_id' => $gatewayPaymentId,
                'status' => PaymentStatus::Paid,
                'raw' => $raw,
            ])->save();

            if ($order->status === OrderStatus::Cancelled) {
                $this->flagCancelledCapture($order);
            } elseif ($order->status === OrderStatus::Placed) {
                $this->transition($order, OrderStatus::Confirmed, null, 'Payment received');
            }

            return $order->fresh();
        });
    }

    public function transition(Order $order, OrderStatus $next, ?User $actor = null, ?string $note = null): Order
    {
        return DB::transaction(function () use ($order, $next, $actor, $note) {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            if ($order->status === $next) {
                return $order;
            }

            if (! $order->status->canTransitionTo($next)) {
                throw ValidationException::withMessages([
                    'status' => "Cannot change order status from {$order->status->label()} to {$next->label()}.",
                ]);
            }

            if ($next === OrderStatus::ReturnRequested && ! $order->withinReturnWindow()) {
                throw ValidationException::withMessages(['return' => 'The return window has closed.']);
            }

            if ($next === OrderStatus::Returned && $order->items()->whereNull('inspection_passed')->exists()) {
                throw ValidationException::withMessages(['return' => 'Inspect every return line before completing the return.']);
            }
            if ($next === OrderStatus::Refunded && $order->payment_status !== PaymentStatus::Refunded) {
                throw ValidationException::withMessages(['return' => 'The gateway must settle the refund first.']);
            }

            $from = $order->status;

            $order->update(array_filter([
                'status' => $next,
                'shipped_at' => $next === OrderStatus::Shipped ? now() : null,
                'delivered_at' => $next === OrderStatus::Delivered && ! $order->delivered_at ? now() : null,
                'cancelled_at' => $next === OrderStatus::Cancelled ? now() : null,
            ], fn ($value) => $value !== null));

            if ($next === OrderStatus::Delivered && $from === OrderStatus::Shipped) {
                ProductUnit::where('order_id', $order->id)->where('status', 'reserved')->update(['status' => 'sold']);

                if ($order->isCod()) {
                    $order->update(['payment_status' => PaymentStatus::Paid, 'paid_at' => now()]);
                }
            }

            if ($next === OrderStatus::Cancelled) {
                $this->restoreStock($order);
                if (in_array($order->payment_status, [PaymentStatus::Paid, PaymentStatus::PartiallyRefunded], true)) {
                    $this->flagCancelledCapture($order);
                }
                if ($order->coupon_code) {
                    Coupon::where('code', $order->coupon_code)->where('used_count', '>', 0)->decrement('used_count');
                }
                $points = -(int) User::find($order->user_id)?->rewardTransactions()->where([
                    'reference_type' => Order::class, 'reference_id' => $order->id, 'type' => 'redeemed',
                ])->sum('points');
                if ($points > 0) {
                    User::findOrFail($order->user_id)->addRewardPoints($points, 'Cancelled order '.$order->code, $order);
                }
            }

            event(new OrderStatusChanged($order->fresh(), $from, $next, $actor, $note));

            return $order->fresh();
        });
    }

    /** @param array<int, array{passed: int, unit_ids?: list<int>}> $inspection */
    public function inspectReturn(Order $order, array $inspection, ?User $actor = null): Order
    {
        return DB::transaction(function () use ($order, $inspection, $actor) {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            if ($order->status === OrderStatus::Returned) {
                return $order;
            }
            if ($order->status !== OrderStatus::ReturnReceived) {
                throw ValidationException::withMessages(['return' => 'Receive the return before inspection.']);
            }
            foreach ($order->items as $item) {
                $line = $inspection[$item->id] ?? [];
                $passed = filter_var($line['passed'] ?? null, FILTER_VALIDATE_INT);
                $ids = array_values(array_unique($line['unit_ids'] ?? []));
                $sold = ProductUnit::where('order_id', $order->id)->where('product_id', $item->product_id)->where('status', 'sold');
                $serialized = (clone $sold)->exists();
                if ($passed === false || $passed < 0 || $passed > $item->qty || ($serialized && count($ids) !== $passed)
                    || (clone $sold)->whereKey($ids)->count() !== count($ids)) {
                    throw ValidationException::withMessages(['return' => 'Enter the quantity and serials that passed inspection for every line.']);
                }
                ProductUnit::whereKey($ids)->update(['status' => 'available', 'order_id' => null]);
                $sold->update(['status' => 'inspection_failed']);
                $item->forceFill(['inspection_passed' => $passed, 'inspection_unit_ids' => json_encode($ids, JSON_THROW_ON_ERROR)])->save();
                if ($passed > 0) {
                    $item->product?->increment('stock_qty', $passed);
                }
            }

            return $this->transition($order, OrderStatus::Returned, $actor, 'Return inspected');
        });
    }

    public function refund(Order $order, ?int $amountPaise = null, ?string $requestKey = null, ?string $reason = null): Order
    {
        return app(OrderRefunds::class)->request($order, $amountPaise, $requestKey, $reason);
    }

    private function flagCancelledCapture(Order $order): void
    {
        app(TicketService::class)->open('system', 'Refund required for cancelled order '.$order->code, $order->user, priority: TicketPriority::Urgent);
    }

    protected function restoreStock(Order $order): void
    {
        foreach ($order->items()->with('product')->get() as $item) {
            $item->product?->increment('stock_qty', $item->qty);

        }
        ProductUnit::where('order_id', $order->id)->where('status', 'reserved')->update(['status' => 'available', 'order_id' => null]);
    }
}
