<?php

namespace App\Http\Controllers;

use App\Contracts\PaymentGateway;
use App\Enums\PaymentStatus;
use App\Models\Brand;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Services\CartService;
use App\Services\OrderService;
use App\Services\ServiceabilityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShopController extends Controller
{
    public function index(Request $request): View
    {
        return view('pages.laptops.index', [
            'brands' => Brand::active()->whereHas('products', fn ($q) => $q->where('is_active', true))->get(),
            'presetCondition' => $request->query('condition'),
            'presetBrand' => $request->query('brand'),
            'presetMaxPrice' => $request->query('max_price'),
        ]);
    }

    public function refurbished(): View
    {
        return $this->index(request()->merge(['condition' => 'refurbished']));
    }

    public function secondHand(): View
    {
        return $this->index(request()->merge(['condition' => 'second_hand']));
    }

    public function brand(Brand $brand): View
    {
        return $this->index(request()->merge(['brand' => $brand->slug]));
    }

    public function underPrice(string $price): View
    {
        return $this->index(request()->merge(['max_price' => (int) $price]));
    }

    public function show(Product $product): View
    {
        abort_unless($product->is_active, 404);

        return view('pages.laptops.show', [
            'product' => $product->load('brand', 'deviceModel'),
            'reviews' => Review::approved()->where('reviewable_type', Product::class)->where('reviewable_id', $product->id)->latest()->take(5)->get(),
            'similar' => Product::active()->inStock()
                ->where('id', '!=', $product->id)
                ->where(fn ($q) => $q->where('brand_id', $product->brand_id)->orWhere('price', '<=', $product->price * 1.3))
                ->take(4)->get(),
            'deliveryEstimate' => app(ServiceabilityService::class)->deliveryEstimate((string) (auth()->user()?->defaultAddress()?->pincode ?? '560001')),
        ]);
    }

    public function thankYou(Order $order): View
    {
        abort_unless($order->user_id === auth()->id(), 403);

        $order->load('items');

        return view('pages.orders.thank-you', ['order' => $order]);
    }

    public function addToCart(Request $request, Product $product, CartService $carts): RedirectResponse
    {
        $request->validate(['qty' => ['nullable', 'integer', 'min:1', 'max:5']]);

        $carts->add($product, (int) $request->input('qty', 1));

        return redirect()->route('cart.index')->with('status', 'Added '.$product->title.' to your cart.');
    }

    public function pay(Order $order): View|RedirectResponse
    {
        abort_unless($order->user_id === auth()->id(), 403);

        if ($order->payment_status === PaymentStatus::Paid) {
            return redirect()->route('orders.thank-you', $order->code);
        }

        if (! $order->razorpay_order_id) {
            app(OrderService::class)->createOnlinePayment($order);
            $order->refresh();
        }

        return view('pages.orders.pay', [
            'order' => $order,
            'gatewayOrder' => [
                'id' => $order->razorpay_order_id,
                'amount' => $order->total,
                'currency' => 'INR',
                'key' => config('services.razorpay.key', 'rzp_test_fake'),
            ],
        ]);
    }

    public function verifyPayment(Request $request, Order $order, PaymentGateway $gateway, OrderService $orders): RedirectResponse
    {
        abort_unless($order->user_id === auth()->id(), 403);

        $data = $request->validate([
            'razorpay_order_id' => ['required', 'string'],
            'razorpay_payment_id' => ['required', 'string'],
            'razorpay_signature' => ['required', 'string'],
        ]);

        if ($data['razorpay_order_id'] !== $order->razorpay_order_id || ! $gateway->verifySignature($data, $data['razorpay_signature'])) {
            return back()->with('error', 'Payment could not be verified. If money was debited, it will be refunded automatically.');
        }

        $orders->markPaid($order, $data['razorpay_payment_id'], $data);

        return redirect()->route('orders.thank-you', $order->code)->with('status', 'Payment received. Thank you!');
    }

    public function toggleWishlist(Product $product)
    {
        $wishlist = session()->get('wishlist', []);

        if (in_array($product->id, $wishlist, true)) {
            $wishlist = array_values(array_diff($wishlist, [$product->id]));
            $message = 'Removed from wishlist.';
        } else {
            $wishlist[] = $product->id;
            $message = 'Saved to wishlist.';
        }

        session()->put('wishlist', $wishlist);

        return back()->with('status', $message);
    }

    public function toggleCompare(Product $product)
    {
        $compare = session()->get('compare', []);

        if (in_array($product->id, $compare, true)) {
            $compare = array_values(array_diff($compare, [$product->id]));
        } elseif (count($compare) >= 3) {
            return back()->with('error', 'You can compare up to 3 laptops at a time.');
        } else {
            $compare[] = $product->id;
        }

        session()->put('compare', $compare);

        return back()->with('status', 'Comparison updated.');
    }

    public function compare(): View
    {
        $ids = session()->get('compare', []);

        return view('pages.laptops.compare', [
            'products' => Product::whereIn('id', $ids)->get(),
        ]);
    }
}
