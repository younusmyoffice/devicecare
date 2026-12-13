<div class="container-page py-8">
    <h1 class="text-2xl font-bold sm:text-3xl">{{ __("Checkout") }}</h1>

    <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_360px]">
        <div class="space-y-4">
            <section class="card-pad">
                <h2 class="text-base font-semibold">{{ __("Delivery address") }}</h2>

                @if ($addresses->isNotEmpty())
                    <div class="mt-3 space-y-2">
                        @foreach ($addresses as $address)
                            <label class="flex cursor-pointer gap-3 rounded-xl border px-4 py-3 text-sm {{ $addressId === $address->id && ! $useNewAddress ? 'border-brand-600 bg-brand-50' : 'border-slate-200' }}">
                                <input type="radio" wire:model.live="addressId" value="{{ $address->id }}" class="mt-1 border-slate-300 text-brand-700" @checked($addressId === $address->id)>
                                <span>
                                    <span class="block font-semibold">{{ $address->label }} — {{ $address->name }}</span>
                                    <span class="block text-xs text-slate-500">{{ $address->line1 }}, {{ $address->line2 }} {{ $address->landmark }}</span>
                                    <span class="block text-xs text-slate-500">{{ $address->city?->name }} — {{ $address->pincode }} · {{ $address->phone }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    <button type="button" wire:click="$toggle('useNewAddress')" class="btn-ghost btn-sm mt-2">
                        {{ $useNewAddress ? 'Use a saved address' : '+ Add a new address' }}
                    </button>
                @endif

                @if ($useNewAddress || $addresses->isEmpty())
                    <div class="mt-4 grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="label" for="c-name">{{ __("Full name") }}</label>
                            <input id="c-name" type="text" wire:model="name" class="input">
                            @error('name') <p class="error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="label" for="c-phone">{{ __("Mobile") }}</label>
                            <input id="c-phone" type="tel" maxlength="10" wire:model="phone" class="input">
                            @error('phone') <p class="error">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label class="label" for="c-line1">{{ __("Address") }}</label>
                            <input id="c-line1" type="text" wire:model="line1" class="input" placeholder="Flat / house no, street">
                            @error('line1') <p class="error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="label" for="c-line2">{{ __("Area") }}</label>
                            <input id="c-line2" type="text" wire:model="line2" class="input">
                        </div>
                        <div>
                            <label class="label" for="c-pincode">{{ __("Pincode") }}</label>
                            <input id="c-pincode" type="text" maxlength="6" wire:model="pincode" class="input">
                            @error('pincode') <p class="error">{{ $message }}</p> @enderror
                        </div>
                    </div>
                @endif
            </section>

            <section class="card-pad">
                <h2 class="text-base font-semibold">{{ __("Delivery option") }}</h2>
                <div class="mt-3 grid gap-2 sm:grid-cols-2">
                    <label class="cursor-pointer rounded-xl border px-4 py-3 text-sm {{ $deliveryType === 'shipping' ? 'border-brand-600 bg-brand-50' : 'border-slate-200' }}">
                        <input type="radio" wire:model.live="deliveryType" value="shipping" class="mr-2 border-slate-300 text-brand-700">
                        Courier delivery <span class="ml-1 text-xs text-emerald-700">{{ __("Free") }}</span>
                    </label>
                    <label class="cursor-pointer rounded-xl border px-4 py-3 text-sm {{ $deliveryType === 'store_pickup' ? 'border-brand-600 bg-brand-50' : 'border-slate-200' }}">
                        <input type="radio" wire:model.live="deliveryType" value="store_pickup" class="mr-2 border-slate-300 text-brand-700">
                        Store pickup — Bengaluru
                    </label>
                </div>
            </section>

            <section class="card-pad">
                <h2 class="text-base font-semibold">{{ __("Payment") }}</h2>
                <div class="mt-3 space-y-2">
                    @foreach ($gatewayOptions as $option)
                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border px-4 py-3 text-sm {{ $paymentMethod === $option['name'] ? 'border-brand-600 bg-brand-50' : 'border-slate-200' }}">
                            <input type="radio" wire:model.live="paymentMethod" value="{{ $option['name'] }}" class="mt-1 border-slate-300 text-brand-700">
                            <span>
                                <span class="block font-semibold">{{ __("Pay online — UPI, cards, netbanking") }} · {{ $option['label'] }}</span>
                                <span class="block text-xs text-slate-500">{{ __('Secured by :gateway. EMI options available on checkout.', ['gateway' => $option['label']]) }}</span>
                            </span>
                        </label>
                    @endforeach
                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border px-4 py-3 text-sm {{ $paymentMethod === 'cod' ? 'border-brand-600 bg-brand-50' : 'border-slate-200' }} {{ $totals['total'] > $codMax ? 'opacity-60' : '' }}">
                        <input type="radio" wire:model.live="paymentMethod" value="cod" class="mt-1 border-slate-300 text-brand-700" @disabled($totals['total'] > $codMax)>
                        <span>
                            <span class="block font-semibold">{{ __("Cash on delivery") }}</span>
                            <span class="block text-xs text-slate-500">Available up to {{ money($codMax) }}. Pay the courier when the laptop arrives.</span>
                        </span>
                    </label>
                </div>

                <div class="mt-4">
                    <label class="label" for="c-notes">{{ __("Order notes (optional)") }}</label>
                    <textarea id="c-notes" wire:model="notes" rows="2" class="input"></textarea>
                </div>
            </section>
        </div>

        <aside class="card h-fit p-5">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">{{ __("Summary") }}</h2>
            <dl class="mt-4 space-y-2 text-sm">
                <div class="flex justify-between"><dt class="text-slate-600">{{ __("Subtotal") }}</dt><dd class="font-medium">{{ money($totals['subtotal']) }}</dd></div>
                @if ($totals['discount'])
                    <div class="flex justify-between text-emerald-700"><dt>{{ __("Coupon") }}</dt><dd>− {{ money($totals['discount']) }}</dd></div>
                @endif
                @if (($totals['points_discount'] ?? 0) > 0)
                    <div class="flex justify-between text-emerald-700"><dt>Reward points ({{ $totals['points_used'] }})</dt><dd>− {{ money($totals['points_discount']) }}</dd></div>
                @endif
                <div class="flex justify-between"><dt class="text-slate-600">{{ __("Delivery") }}</dt><dd class="font-medium">{{ $totals['shipping'] === 0 ? 'Free' : money($totals['shipping']) }}</dd></div>
                <div class="flex justify-between border-t border-slate-200 pt-2 text-base"><dt class="font-semibold">{{ __("Payable") }}</dt><dd class="font-bold">{{ money($totals['total']) }}</dd></div>
            </dl>

            <button type="button" wire:click="placeOrder" class="btn-accent mt-5 w-full" wire:loading.attr="disabled">
                <span wire:loading.remove>{{ __("Place order") }}</span>
                <span wire:loading>{{ __("Placing order…") }}</span>
            </button>

            <p class="mt-3 text-center text-[11px] text-slate-500">{{ __(":invoice · 7-day replacement · 6-month warranty", ['invoice' => gst_registered() ? 'GST invoice' : 'Invoice']) }}</p>

            <p class="mt-2 text-center text-[11px] text-slate-500">
                {{ __('By placing this order you agree to our') }}
                <a href="{{ route('pages.show', 'terms') }}" class="underline" target="_blank" rel="noopener">{{ __('Terms of Service') }}</a>,
                <a href="{{ route('pages.show', 'refund-policy') }}" class="underline" target="_blank" rel="noopener">{{ __('Refund Policy') }}</a>
                {{ __('and') }}
                <a href="{{ route('pages.show', 'privacy-policy') }}" class="underline" target="_blank" rel="noopener">{{ __('Privacy Policy') }}</a>.
            </p>
        </aside>
    </div>
</div>
