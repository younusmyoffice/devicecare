<?php

namespace App\Livewire\Shop;

use App\Contracts\PaymentGateway;
use App\Services\CartService;
use App\Services\OrderService;
use App\Services\Payments\FakePaymentGateway;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.site')]
class CheckoutPage extends Component
{
    public ?int $addressId = null;

    public bool $useNewAddress = false;

    public string $name = '';

    public string $phone = '';

    public string $line1 = '';

    public string $line2 = '';

    public string $landmark = '';

    public string $pincode = '';

    public string $deliveryType = 'shipping';

    public string $paymentMethod = 'razorpay';

    public string $notes = '';

    public function mount(CartService $carts): void
    {
        if ($carts->cart()->items()->count() === 0) {
            $this->redirect(route('cart.index'), navigate: false);

            return;
        }

        $user = Auth::user();
        $this->name = $user->name;
        $this->phone = $user->phone ?? '';
        $default = $user->addresses()->orderByDesc('is_default')->first();

        if ($default) {
            $this->addressId = $default->id;
        } else {
            $this->useNewAddress = true;
        }
    }

    public function placeOrder(CartService $carts, OrderService $orders): void
    {
        $user = Auth::user();

        $this->validate([
            'deliveryType' => ['required', 'in:shipping,store_pickup'],
            'paymentMethod' => ['required', 'in:razorpay,cod'],
        ]);

        if ($this->useNewAddress || ! $this->addressId) {
            $this->validate([
                'name' => ['required', 'string', 'max:120'],
                'phone' => ['required', 'regex:/^[6-9]\d{9}$/'],
                'line1' => ['required', 'string', 'max:191'],
                'pincode' => ['required', 'digits:6'],
            ]);

            $city = current_city();

            $snapshot = [
                'name' => $this->name,
                'phone' => $this->phone,
                'line1' => $this->line1,
                'line2' => $this->line2,
                'landmark' => $this->landmark,
                'city' => $city?->name,
                'state' => $city?->state,
                'pincode' => $this->pincode,
            ];

            if ($this->deliveryType === 'shipping') {
                $address = $user->addresses()->create([
                    'label' => 'Checkout',
                    'name' => $this->name,
                    'phone' => $this->phone,
                    'line1' => $this->line1,
                    'line2' => $this->line2,
                    'landmark' => $this->landmark,
                    'city_id' => $city?->id,
                    'pincode' => $this->pincode,
                ]);
                $this->addressId = $address->id;
            }
        } else {
            $address = $user->addresses()->findOrFail($this->addressId);
            $snapshot = $address->toSnapshot();
            $snapshot['state'] = $address->city?->state;
        }

        $order = $orders->place($user, $carts->cart(), [
            'shipping_address' => $snapshot,
            'billing_address' => $snapshot,
            'customer_name' => $this->name,
            'customer_phone' => $this->phone,
            'customer_email' => $user->email,
            'delivery_type' => $this->deliveryType,
            'payment_method' => $this->paymentMethod,
            'notes' => $this->notes,
        ]);

        if ($this->paymentMethod === 'cod') {
            $this->redirect(route('orders.thank-you', $order->code));

            return;
        }

        $gatewayOrder = $orders->createOnlinePayment($order);

        if (app(PaymentGateway::class) instanceof FakePaymentGateway) {
            $orders->markPaid($order, 'fake_'.strtolower(Str::random(12)), ['fake' => true]);

            $this->redirect(route('orders.thank-you', $order->code));

            return;
        }

        session()->put('checkout.order', $order->code);
        $this->redirect(route('checkout.pay', $order->code));
    }

    public function render(CartService $carts)
    {
        return view('livewire.shop.checkout-page', [
            'addresses' => Auth::user()->addresses()->with('city')->get(),
            'totals' => $carts->totals(),
            'codMax' => (int) config('brand.cod_max_amount'),
        ]);
    }
}
