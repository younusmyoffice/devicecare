<div class="container-page py-8">
    <div class="mx-auto max-w-5xl">
        <p class="text-xs font-semibold uppercase tracking-wide text-brand-700">{{ __("E-waste pickup") }}</p>
        <h1 class="mt-1 text-2xl font-bold sm:text-3xl">{{ __("Schedule a doorstep scrap pickup") }}</h1>
        <p class="mt-2 text-sm text-slate-600">{{ __("Enter approximate quantities \u2014 our agent weighs everything on site and pays instantly by UPI or cash.") }}</p>

        @if ($pickupCode)
            <div class="card-pad mt-6 text-center">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" class="h-7 w-7"><path d="m5 13 4 4L19 7"/></svg>
                </div>
                <h2 class="mt-4 text-2xl font-bold">{{ __("Pickup scheduled") }}</h2>
                <p class="mt-2 text-sm text-slate-600">{{ __("Your pickup") }} <strong>{{ $pickupCode }}</strong> {{ __("is booked. We'll call you before the agent arrives.") }}</p>
                <div class="mt-6 flex flex-wrap justify-center gap-3">
                    <a href="{{ route('track.show', ['code' => $pickupCode]) }}" class="btn-primary">{{ __("Track pickup") }}</a>
                    <a href="{{ route('scrap.rates') }}" class="btn-outline">{{ __("View rate card") }}</a>
                </div>
            </div>
        @else
            <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_320px]">
                <div class="card-pad">
                    @foreach ($rateCard as $category => $rows)
                        <div class="mb-5">
                            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">{{ $category }}</h2>
                            <div class="mt-2 divide-y divide-slate-100">
                                @foreach ($rows as $row)
                                    <div class="flex items-center justify-between gap-4 py-2">
                                        <div class="text-sm">
                                            <span class="font-medium">{{ $row['name'] }}</span>
                                            <span class="ml-2 text-xs text-slate-500">{{ money($row['rate']) }} / {{ $row['unit'] }}</span>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <input type="number" min="0" step="0.5" wire:model.live.debounce.400ms="quantities.{{ $row['id'] }}" class="input w-24 py-1.5 text-sm" placeholder="0">
                                            <span class="w-8 text-xs text-slate-500">{{ $row['unit'] }}</span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                    @error('quantities') <p class="error">{{ $message }}</p> @enderror

                    <h2 class="mt-6 text-lg font-semibold">{{ __("Pickup details") }}</h2>
                    <div class="mt-3 grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="label" for="p-name">{{ __("Full name") }}</label>
                            <input id="p-name" type="text" wire:model="customerName" class="input">
                            @error('customerName') <p class="error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="label" for="p-phone">{{ __("Mobile") }}</label>
                            <input id="p-phone" type="tel" maxlength="10" wire:model="customerPhone" class="input">
                            @error('customerPhone') <p class="error">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label class="label" for="p-address">{{ __("Pickup address") }}</label>
                            <input id="p-address" type="text" wire:model="addressLine1" class="input">
                            @error('addressLine1') <p class="error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="label" for="p-pincode">{{ __("Pincode") }}</label>
                            <input id="p-pincode" type="text" maxlength="6" wire:model="pincode" class="input">
                            @error('pincode') <p class="error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="label" for="p-date">{{ __("Preferred date") }}</label>
                            <input id="p-date" type="date" wire:model="slotDate" min="{{ now()->toDateString() }}" class="input">
                        </div>
                        <div>
                            <label class="label" for="p-slot">{{ __("Slot") }}</label>
                            <select id="p-slot" wire:model="timeSlotId" class="input">
                                <option value="">{{ __("Any time") }}</option>
                                @foreach ($slots as $slot)
                                    <option value="{{ $slot->id }}">{{ $slot->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="label" for="p-type">{{ __("Pickup type") }}</label>
                            <select id="p-type" wire:model="type" class="input">
                                <option value="household">{{ __("Household") }}</option>
                                <option value="business">{{ __("Business \/ office") }}</option>
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="label" for="p-notes">{{ __("Notes (optional)") }}</label>
                            <textarea id="p-notes" rows="2" wire:model="notes" class="input"></textarea>
                        </div>
                    </div>
                </div>

                <aside class="card h-fit p-5">
                    <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">{{ __("Estimated payout") }}</h2>
                    <p class="mt-2 text-3xl font-bold text-brand-800">{{ money($estimate) }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ __("Indicative only. Final amount is based on actual weight and condition at pickup.") }}</p>
                    <button type="button" wire:click="submit" class="btn-accent mt-5 w-full" wire:loading.attr="disabled">{{ __("Confirm pickup") }}</button>
                    <p class="mt-3 text-center text-[11px] text-slate-500">{{ __("Free pickup \u00b7 Instant payment \u00b7 Data destruction on request") }}</p>
                </aside>
            </div>
        @endif
    </div>
</div>
