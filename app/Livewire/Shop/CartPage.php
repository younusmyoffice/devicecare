<?php

namespace App\Livewire\Shop;

use App\Services\CartService;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.site')]
class CartPage extends Component
{
    public string $coupon = '';

    public function add(int $itemId, CartService $carts): void
    {
        $item = $carts->cart()->items()->findOrFail($itemId);
        $carts->update($itemId, $item->qty + 1);
    }

    public function removeOne(int $itemId, CartService $carts): void
    {
        $item = $carts->cart()->items()->findOrFail($itemId);
        $carts->update($itemId, $item->qty - 1);
    }

    public function remove(int $itemId, CartService $carts): void
    {
        $carts->remove($itemId);
    }

    public function applyCoupon(CartService $carts): void
    {
        $this->validate(['coupon' => ['required', 'string', 'max:30']]);

        try {
            $carts->applyCoupon($this->coupon);
            $this->coupon = '';
            session()->flash('status', 'Coupon applied.');
        } catch (ValidationException $e) {
            $this->addError('coupon', collect($e->errors())->flatten()->first());
        }
    }

    public function removeCoupon(CartService $carts): void
    {
        $carts->removeCoupon();
    }

    public function render(CartService $carts)
    {
        $cart = $carts->cart()->load('items.product.brand');

        return view('livewire.shop.cart-page', [
            'cart' => $cart,
            'totals' => $carts->totals(),
        ]);
    }
}
