<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\Coupon;
use App\Models\Product;
use App\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CartController extends Controller
{
    public function __construct(protected CartService $carts) {}

    public function show(Request $request): JsonResponse
    {
        return response()->json($this->payload($this->carts->userCart($request->user())->load('items.product.brand')));
    }

    public function addItem(Request $request): JsonResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'qty' => ['nullable', 'integer', 'min:1', 'max:5'],
        ]);

        $product = Product::active()->findOrFail($data['product_id']);
        $cart = $this->carts->userCart($request->user());
        $item = $cart->items()->where('product_id', $product->id)->first();
        $newQty = ($item?->qty ?? 0) + (int) ($data['qty'] ?? 1);

        if ($newQty > $product->stock_qty) {
            throw ValidationException::withMessages(['qty' => 'Only '.$product->stock_qty.' unit(s) available.']);
        }

        $cart->items()->updateOrCreate(
            ['product_id' => $product->id],
            ['qty' => $newQty, 'price' => $product->price]
        );

        return response()->json($this->payload($cart->fresh('items.product.brand')), 201);
    }

    public function updateItem(Request $request, int $item): JsonResponse
    {
        $data = $request->validate(['qty' => ['required', 'integer', 'min:0', 'max:5']]);

        $cart = $this->carts->userCart($request->user());
        $cartItem = $cart->items()->with('product')->findOrFail($item);

        if ($data['qty'] === 0) {
            $cartItem->delete();
        } elseif ($cartItem->product && $data['qty'] > $cartItem->product->stock_qty) {
            throw ValidationException::withMessages(['qty' => 'Only '.$cartItem->product->stock_qty.' unit(s) available.']);
        } else {
            $cartItem->update(['qty' => $data['qty']]);
        }

        return response()->json($this->payload($cart->fresh('items.product.brand')));
    }

    public function removeItem(Request $request, int $item): JsonResponse
    {
        $cart = $this->carts->userCart($request->user());
        $cart->items()->whereKey($item)->delete();

        return response()->json($this->payload($cart->fresh('items.product.brand')));
    }

    public function applyCoupon(Request $request): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:40']]);

        $cart = $this->carts->userCart($request->user())->load('items.product');
        $coupon = Coupon::whereRaw('UPPER(code) = ?', [strtoupper(trim($data['code']))])->first();

        if (! $coupon || ! $coupon->isUsable($cart->subtotal())) {
            throw ValidationException::withMessages(['code' => 'This coupon is not valid for your cart.']);
        }

        $cart->update(['coupon_code' => $coupon->code]);

        return response()->json($this->payload($cart->fresh('items.product.brand')));
    }

    public function removeCoupon(Request $request): JsonResponse
    {
        $cart = $this->carts->userCart($request->user())->load('items.product.brand');
        $cart->update(['coupon_code' => null]);

        return response()->json($this->payload($cart->fresh('items.product.brand')));
    }

    protected function payload(Cart $cart): array
    {
        $totals = $this->carts->totalsFor($cart);

        return [
            'items' => $cart->items->map(fn ($item) => [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'slug' => $item->product?->slug,
                'title' => $item->product?->title,
                'brand' => $item->product?->brand?->name,
                'qty' => $item->qty,
                'price' => ['paise' => $item->price, 'formatted' => money($item->price)],
                'line_total' => ['paise' => $item->price * $item->qty, 'formatted' => money($item->price * $item->qty)],
            ])->values(),
            'coupon' => $totals['coupon']?->only(['code', 'type', 'value']),
            'totals' => [
                'subtotal' => ['paise' => $totals['subtotal'], 'formatted' => money($totals['subtotal'])],
                'discount' => ['paise' => $totals['discount'], 'formatted' => money($totals['discount'])],
                'tax' => ['paise' => $totals['tax'], 'formatted' => money($totals['tax'])],
                'shipping' => ['paise' => $totals['shipping'], 'formatted' => money($totals['shipping'])],
                'total' => ['paise' => $totals['total'], 'formatted' => money($totals['total'])],
            ],
        ];
    }
}
