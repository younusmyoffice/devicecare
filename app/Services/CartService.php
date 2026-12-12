<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\ValidationException;

class CartService
{
    public function cart(): Cart
    {
        $userId = Auth::id();
        $sessionId = Session::getId();

        $cart = Cart::query()
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->when(! $userId, fn ($q) => $q->whereNull('user_id')->where('session_id', $sessionId))
            ->first();

        if (! $cart) {
            $cart = Cart::create([
                'user_id' => $userId,
                'session_id' => $userId ? null : $sessionId,
            ]);
        }

        return $cart;
    }

    /**
     * Deterministic cart for token-authenticated API users, who have no session.
     */
    public function userCart(User $user): Cart
    {
        return Cart::firstOrCreate(['user_id' => $user->id]);
    }

    public function add(Product $product, int $qty = 1): Cart
    {
        $cart = $this->cart();

        if (! $product->is_active || ! $product->inStock()) {
            throw ValidationException::withMessages(['cart' => 'This laptop is out of stock.']);
        }

        $item = $cart->items()->where('product_id', $product->id)->first();
        $newQty = ($item?->qty ?? 0) + $qty;

        if ($newQty > $product->stock_qty) {
            throw ValidationException::withMessages(['cart' => 'Only '.$product->stock_qty.' unit(s) available.']);
        }

        $cart->items()->updateOrCreate(
            ['product_id' => $product->id],
            ['qty' => $newQty, 'price' => $product->price]
        );

        return $cart->fresh('items');
    }

    public function update(int $itemId, int $qty): void
    {
        $cart = $this->cart();
        $item = $cart->items()->findOrFail($itemId);

        if ($qty <= 0) {
            $item->delete();

            return;
        }

        if ($qty > $item->product->stock_qty) {
            throw ValidationException::withMessages(['cart' => 'Only '.$item->product->stock_qty.' unit(s) available.']);
        }

        $item->update(['qty' => $qty]);
    }

    public function remove(int $itemId): void
    {
        $this->cart()->items()->whereKey($itemId)->delete();
    }

    public function clear(): void
    {
        $cart = $this->cart();
        $cart->items()->delete();
        $cart->update(['coupon_code' => null]);
    }

    public function mergeForUser(User $user): void
    {
        $sessionId = Session::getId();

        $guestCart = Cart::whereNull('user_id')->where('session_id', $sessionId)->first();

        if (! $guestCart || $guestCart->items()->count() === 0) {
            return;
        }

        $userCart = Cart::firstOrCreate(['user_id' => $user->id]);

        foreach ($guestCart->items as $item) {
            $existing = $userCart->items()->where('product_id', $item->product_id)->first();

            if ($existing) {
                $existing->update(['qty' => min($existing->qty + $item->qty, $item->product->stock_qty)]);
            } else {
                $userCart->items()->create([
                    'product_id' => $item->product_id,
                    'qty' => $item->qty,
                    'price' => $item->price,
                ]);
            }
        }

        $guestCart->delete();
    }

    public function applyCoupon(string $code): Coupon
    {
        $cart = $this->cart();
        $coupon = Coupon::whereRaw('UPPER(code) = ?', [strtoupper(trim($code))])->first();

        if (! $coupon || ! $coupon->isUsable($cart->subtotal())) {
            throw ValidationException::withMessages(['coupon' => 'This coupon is not valid for your cart.']);
        }

        $cart->update(['coupon_code' => $coupon->code]);

        return $coupon;
    }

    public function removeCoupon(): void
    {
        $this->cart()->update(['coupon_code' => null]);
    }

    /**
     * @return array{subtotal: int, discount: int, shipping: int, tax: int, total: int, coupon: ?Coupon, points_used: int, points_discount: int}
     */
    public function totals(): array
    {
        return $this->totalsFor($this->cart());
    }

    /**
     * @return array{subtotal: int, discount: int, shipping: int, tax: int, total: int, coupon: ?Coupon, points_used: int, points_discount: int}
     */
    public function totalsFor(Cart $cart): array
    {
        $cart->load('items.product');
        $subtotal = $cart->subtotal();

        $coupon = $cart->coupon_code ? Coupon::where('code', $cart->coupon_code)->first() : null;
        $discount = $coupon && $coupon->isUsable($subtotal) ? $coupon->discountFor($subtotal) : 0;

        $shipping = 0;
        $taxable = max(0, $subtotal - $discount);
        $tax = gst_registered() ? (int) round($taxable * 18 / 118) : 0;

        // Reward redemption: 1 point = ₹1, capped at 50% of the payable amount.
        $pointsUsed = 0;
        $pointsDiscount = 0;

        if ($cart->user_id && auth()->id() === $cart->user_id) {
            $balance = (int) (auth()->user()?->reward_points ?? 0);
            $requested = (int) session('redeem_points', 0);
            $cap = intdiv($taxable, 200);

            $pointsUsed = max(0, min($requested, $balance, $cap));
            $pointsDiscount = $pointsUsed * 100;
        }

        return [
            'subtotal' => $subtotal,
            'discount' => $discount,
            'shipping' => $shipping,
            'tax' => $tax,
            'total' => max(0, $taxable - $pointsDiscount) + $shipping,
            'coupon' => $coupon,
            'points_used' => $pointsUsed,
            'points_discount' => $pointsDiscount,
        ];
    }
}
