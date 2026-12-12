<div class="container-page py-8">
    <h1 class="text-2xl font-bold sm:text-3xl">{{ __("Your cart") }}</h1>

    @if (session('status'))
        <div class="mt-4 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('status') }}</div>
    @endif

    @if ($cart->items->isEmpty())
        <div class="card-pad mt-6 text-center">
            <p class="text-sm text-slate-600">{{ __("Your cart is empty.") }}</p>
            <a href="{{ route('laptops.index') }}" class="btn-primary mt-4">{{ __("Browse refurbished laptops") }}</a>
        </div>
    @else
        <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_360px]">
            <div class="space-y-3">
                @foreach ($cart->items as $item)
                    <div class="card flex gap-4 p-4">
                        <a href="{{ route('laptops.show', $item->product) }}" class="h-24 w-32 shrink-0 overflow-hidden rounded-xl bg-slate-100">
                            @if ($item->product->primaryPhoto())
                                <img src="{{ asset('storage/'.$item->product->primaryPhoto()) }}" alt="{{ $item->product->title }}" loading="lazy" decoding="async" width="96" height="96" class="h-full w-full object-cover">
                            @else
                                <span class="flex h-full items-center justify-center text-xs font-semibold text-brand-800">{{ $item->product->brand?->name }}</span>
                            @endif
                        </a>
                        <div class="flex flex-1 flex-col">
                            <div class="flex justify-between gap-3">
                                <div>
                                    <a href="{{ route('laptops.show', $item->product) }}" class="text-sm font-semibold text-slate-900 hover:text-brand-700">{{ $item->product->title }}</a>
                                    <p class="mt-1 text-xs text-slate-500">{{ $item->product->cpu }} · {{ $item->product->ram }} · {{ $item->product->storage }}</p>
                                </div>
                                <button type="button" wire:click="remove({{ $item->id }})" class="text-xs text-slate-500 hover:text-rose-600">{{ __("Remove") }}</button>
                            </div>

                            <div class="mt-auto flex items-center justify-between pt-3">
                                <div class="flex items-center gap-2">
                                    <button type="button" wire:click="removeOne({{ $item->id }})" class="h-8 w-8 rounded-lg border border-slate-300 text-sm" aria-label="Decrease quantity">−</button>
                                    <span class="w-6 text-center text-sm font-semibold">{{ $item->qty }}</span>
                                    <button type="button" wire:click="add({{ $item->id }})" class="h-8 w-8 rounded-lg border border-slate-300 text-sm" aria-label="Increase quantity">+</button>
                                </div>
                                <span class="text-sm font-bold">{{ money($item->lineTotal()) }}</span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <aside class="card h-fit p-5">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">{{ __("Order summary") }}</h2>

                <dl class="mt-4 space-y-2 text-sm">
                    <div class="flex justify-between"><dt class="text-slate-600">{{ __("Subtotal") }}</dt><dd class="font-medium">{{ money($totals['subtotal']) }}</dd></div>
                    @if ($totals['discount'])
                        <div class="flex justify-between text-emerald-700"><dt>{{ __("Coupon discount") }}</dt><dd>− {{ money($totals['discount']) }}</dd></div>
                    @endif
                    @if (($totals['points_discount'] ?? 0) > 0)
                        <div class="flex justify-between text-emerald-700"><dt>{{ __("Reward points") }}</dt><dd>− {{ money($totals['points_discount']) }}</dd></div>
                    @endif
                    <div class="flex justify-between"><dt class="text-slate-600">{{ __("Delivery") }}</dt><dd class="font-medium">{{ $totals['shipping'] === 0 ? 'Free' : money($totals['shipping']) }}</dd></div>
                    @if (gst_registered() && $totals['tax'] > 0)
                        <div class="flex justify-between text-xs text-slate-500"><dt>{{ __("Includes GST") }}</dt><dd>{{ money($totals['tax']) }}</dd></div>
                    @endif
                    <div class="mt-2 flex justify-between border-t border-slate-200 pt-3 text-base"><dt class="font-semibold">{{ __("Total") }}</dt><dd class="font-bold">{{ money($totals['total']) }}</dd></div>
                </dl>

                <div class="mt-4">
                    @if ($totals['coupon'])
                        <div class="flex items-center justify-between rounded-lg bg-emerald-50 px-3 py-2 text-xs text-emerald-700">
                            <span>Coupon {{ $totals['coupon']->code }} applied</span>
                            <button type="button" wire:click="removeCoupon" class="font-semibold underline">{{ __("Remove") }}</button>
                        </div>
                    @else
                        <label class="label" for="coupon">{{ __("Coupon code") }}</label>
                        <div class="flex gap-2">
                            <input id="coupon" type="text" wire:model="coupon" class="input" placeholder="SAVE10">
                            <button type="button" wire:click="applyCoupon" class="btn-outline btn-sm">{{ __("Apply") }}</button>
                        </div>
                        @error('coupon') <p class="error">{{ $message }}</p> @enderror
                    @endif
                </div>

                <div class="mt-4 rounded-lg border border-brand-100 bg-brand-50/60 p-3">
                    <p class="text-xs font-semibold uppercase tracking-wide text-brand-800">{{ __("Reward points") }}</p>
                    @if ($pointsApplied > 0)
                        <div class="mt-1 flex items-center justify-between text-xs text-brand-900">
                            <span>{{ $pointsApplied }} points applied (₹{{ number_format($pointsApplied) }} off)</span>
                            <button type="button" wire:click="removePoints" class="font-semibold underline">{{ __("Remove") }}</button>
                        </div>
                    @elseif ($pointsBalance > 0 && auth()->check())
                        <p class="mt-1 text-xs text-slate-600">You have {{ number_format($pointsBalance) }} points. 1 point = ₹1, up to 50% of the cart.</p>
                        <div class="mt-2 flex gap-2">
                            <input type="number" min="1" max="{{ $pointsBalance }}" wire:model="points" class="input" placeholder="Points to redeem">
                            <button type="button" wire:click="applyPoints" class="btn-outline btn-sm">{{ __("Redeem") }}</button>
                        </div>
                        @error('points') <p class="error">{{ $message }}</p> @enderror
                    @else
                        <p class="mt-1 text-xs text-slate-600">{{ __("Earn points on completed repairs, orders and pickups.") }}</p>
                    @endif
                </div>

                <a href="{{ route('checkout') }}" class="btn-accent mt-5 w-full">{{ __("Proceed to checkout") }}</a>
                <p class="mt-3 text-center text-[11px] text-slate-500">{{ __("7-day replacement · :invoice · Secure Cashfree payment", ['invoice' => gst_registered() ? 'GST invoice' : 'Invoice']) }}</p>
            </aside>
        </div>
    @endif
</div>
