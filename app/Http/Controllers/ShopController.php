<?php

namespace App\Http\Controllers;

use App\Enums\PaymentStatus;
use App\Models\Brand;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Services\CartService;
use App\Services\OrderService;
use App\Services\Payments\CashfreePaymentGateway;
use App\Services\Payments\PaymentManager;
use App\Services\ProductCatalog;
use App\Services\ProductReviews;
use App\Services\ServiceabilityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ShopController extends Controller
{
    /**
     * @param  array{title?: string, heading?: string, description?: string}  $seo
     */
    public function index(Request $request, array $seo = []): View
    {
        return view('pages.laptops.index', [
            'seo' => $seo + [
                'title' => 'Buy refurbished & second-hand laptops',
                'heading' => 'Refurbished & second-hand laptops',
                'description' => 'Tested refurbished laptops with 6-month warranty, invoice and free delivery. Filter by brand, budget and condition.',
            ],
        ] + app(ProductCatalog::class)->browse($request));
    }

    public function refurbished(): View
    {
        return $this->index(request()->merge(['condition' => 'refurbished']), [
            'title' => 'Refurbished laptops with warranty',
            'heading' => 'Refurbished laptops',
            'description' => 'Certified refurbished laptops from Dell, HP, Lenovo and Apple — 40-point tested, graded A+ to B, with 6-month warranty and invoice.',
        ]);
    }

    public function secondHand(): View
    {
        return $this->index(request()->merge(['condition' => 'second_hand']), [
            'title' => 'Second-hand laptops at the best price',
            'heading' => 'Second-hand laptops',
            'description' => 'Budget second-hand laptops checked by our technicians, with honest condition notes, battery health and warranty.',
        ]);
    }

    public function brand(Brand $brand): View
    {
        return $this->index(request()->merge(['brand' => $brand->slug]), [
            'title' => "Refurbished {$brand->name} laptops",
            'heading' => "{$brand->name} laptops",
            'description' => "Refurbished and second-hand {$brand->name} laptops, tested and graded, with warranty, invoice and free delivery.",
        ]);
    }

    public function underPrice(string $price): View
    {
        $label = '₹'.number_format((int) $price);

        return $this->index(request()->merge(['max_price' => (int) $price]), [
            'title' => "Laptops under {$label}",
            'heading' => "Laptops under {$label}",
            'description' => "Refurbished and second-hand laptops under {$label}: tested, graded and covered by warranty. Great for students and office work.",
        ]);
    }

    public function show(Product $product): View
    {
        abort_unless($product->is_active, 404);

        return view('pages.laptops.show', [
            'product' => $product->load('brand', 'deviceModel'),
            'canReview' => auth()->check() && app(ProductReviews::class)->eligible(auth()->user(), $product),
            'reviews' => Review::approved()->where('reviewable_type', Product::class)->where('reviewable_id', $product->id)->latest()->take(5)->get(),
            'similar' => Product::active()->inStock()->with('brand')
                ->where('id', '!=', $product->id)
                ->where(fn ($q) => $q->where('brand_id', $product->brand_id)->orWhere('price', '<=', $product->price * 1.3))
                ->take(4)->get(),
            'deliveryEstimate' => app(ServiceabilityService::class)->deliveryEstimate((string) (auth()->user()?->defaultAddress()?->pincode ?? '560001')),
        ]);
    }

    public function thankYou(Order $order): View
    {
        Gate::authorize('own', $order);

        $order->load('items');

        return view('pages.orders.thank-you', ['order' => $order]);
    }

    public function review(Request $request, Product $product, ProductReviews $reviews): RedirectResponse
    {
        $reviews->submit($request->user(), $product, $request->only(['rating', 'title', 'comment']));

        return back()->with('status', 'Review submitted for moderation.');
    }

    public function addToCart(Request $request, Product $product, CartService $carts): RedirectResponse
    {
        $request->validate(['qty' => ['nullable', 'integer', 'min:1', 'max:5']]);

        $carts->add($product, (int) $request->input('qty', 1));

        return redirect()->route('cart.index')->with('status', 'Added '.$product->title.' to your cart.');
    }

    public function pay(Order $order, PaymentManager $gateways): View|RedirectResponse
    {
        abort_unless($gateways->checkoutAvailable(), 403);
        Gate::authorize('own', $order);

        if ($order->payment_status === PaymentStatus::Paid) {
            return redirect()->route('orders.thank-you', $order->code);
        }

        if (! $order->gateway_order_id) {
            app(OrderService::class)->createOnlinePayment($order);
            $order->refresh();
        }

        $gatewayName = $order->payment_gateway ?: $gateways->default();

        return view('pages.orders.pay', [
            'order' => $order,
            'gateway' => $gatewayName,
            'gatewayOrder' => [
                'id' => $order->gateway_order_id,
                'amount' => $order->total,
                'currency' => 'INR',
                'key' => $gatewayName === 'cashfree' ? config('payments.cashfree.client_id') : config('services.razorpay.key', 'rzp_test_fake'),
                'payment_session_id' => $gatewayName === 'cashfree'
                    ? ($order->payments()->latest('id')->first()?->raw['payment_session_id'] ?? null)
                    : null,
            ],
        ]);
    }

    public function verifyPayment(Request $request, Order $order, PaymentManager $gateways, OrderService $orders): RedirectResponse
    {
        abort_unless($gateways->checkoutAvailable(), 403);
        Gate::authorize('own', $order);

        $gateway = $gateways->gateway($order->payment_gateway ?: $gateways->default());

        if ($order->payment_gateway === 'cashfree') {
            $data = $request->validate(['cf_payment_id' => ['nullable', 'string']]);
            $payment = ! empty($data['cf_payment_id'])
                ? $gateway->fetchPayment((string) $order->gateway_order_id, $data['cf_payment_id'])
                : ($gateway instanceof CashfreePaymentGateway
                    ? $gateway->latestPayment((string) $order->gateway_order_id)
                    : ['id' => '', 'status' => 'pending', 'amount' => 0]);

            if ($payment['status'] !== 'captured' || $payment['id'] === '' || $payment['amount'] !== $order->total
                || ($payment['order_id'] ?? null) !== $order->gateway_order_id) {
                return back()->with('error', 'Payment is not complete yet. If money was debited, it will be reconciled automatically.');
            }

            $orders->markPaid($order, $payment['id'], $payment + ['verified' => true]);

            return redirect()->route('orders.thank-you', $order->code)->with('status', 'Payment received. Thank you!');
        }

        $data = $request->validate([
            'razorpay_order_id' => ['required', 'string'],
            'razorpay_payment_id' => ['required', 'string'],
            'razorpay_signature' => ['required', 'string'],
        ]);

        if ($data['razorpay_order_id'] !== $order->razorpay_order_id || ! $gateway->verifySignature($data, $data['razorpay_signature'])) {
            return back()->with('error', 'Payment could not be verified. If money was debited, it will be refunded automatically.');
        }

        $verified = $gateway->fetchPayment((string) ($order->gateway_order_id ?: $order->razorpay_order_id), $data['razorpay_payment_id']);

        if ($verified['status'] !== 'captured' || $verified['id'] !== $data['razorpay_payment_id']
            || ($verified['order_id'] ?? null) !== $data['razorpay_order_id'] || (! $gateway->isFake() && $verified['amount'] !== $order->total)) {
            return back()->with('error', 'The payment is not captured yet. Please contact support if money was debited.');
        }

        $orders->markPaid($order, $data['razorpay_payment_id'], $data + $verified);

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
            'products' => Product::whereIn('id', $ids)->with('brand')->get(),
        ]);
    }
}
