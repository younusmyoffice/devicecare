<div class="container-page py-8">
    <div class="mx-auto max-w-4xl">
        <p class="text-xs font-semibold uppercase tracking-wide text-brand-700">{{ __("Sell your device") }}</p>
        <h1 class="mt-1 text-2xl font-bold sm:text-3xl">{{ __("Get an instant price estimate") }}</h1>

        @if ($step < 6)
            <div class="mt-6 card-pad">
                @if ($step === 1)
                    <h2 class="text-lg font-semibold">{{ __("What are you selling?") }}</h2>
                    <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3">
                        @foreach ($categories as $item)
                            <button type="button" wire:click="selectCategory({{ $item->id }})" class="rounded-xl border border-slate-200 p-4 text-left text-sm font-semibold hover:border-brand-600 hover:bg-brand-50">{{ $item->name }}</button>
                        @endforeach
                    </div>
                @endif

                @if ($step === 2)
                    <h2 class="text-lg font-semibold">{{ __("Select brand") }}</h2>
                    <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                        @foreach ($brands as $item)
                            <button type="button" wire:click="selectBrand({{ $item->id }})" class="rounded-xl border border-slate-200 px-4 py-3 text-sm font-medium hover:border-brand-600 hover:bg-brand-50">{{ $item->name }}</button>
                        @endforeach
                    </div>
                    <button type="button" wire:click="back" class="btn-ghost btn-sm mt-4">{{ __("\u2190 Back") }}</button>
                @endif

                @if ($step === 3)
                    <h2 class="text-lg font-semibold">{{ __("Select model") }}</h2>
                    <div class="mt-4 max-h-80 space-y-2 overflow-y-auto">
                        @foreach ($models as $item)
                            <button type="button" wire:click="selectModel({{ $item->id }})" class="w-full rounded-xl border border-slate-200 px-4 py-3 text-left text-sm hover:border-brand-600 hover:bg-brand-50">
                                {{ $item->name }} <span class="text-xs text-slate-500">{{ $item->year }}</span>
                            </button>
                        @endforeach
                    </div>
                    <button type="button" wire:click="back" class="btn-ghost btn-sm mt-4">{{ __("\u2190 Back") }}</button>
                @endif

                @if ($step === 4)
                    <h2 class="text-lg font-semibold">{{ __("Condition questionnaire") }}</h2>
                    <p class="mt-1 text-sm text-slate-600">{{ $deviceModel?->brand?->name }} {{ $deviceModel?->name }}</p>

                    @if ($variants->isNotEmpty())
                        <div class="mt-4">
                            <label class="label" for="variant">{{ __("Variant") }}</label>
                            <select id="variant" wire:model.live="answers.variant" class="input max-w-sm">
                                @foreach ($variants as $variant)
                                    <option value="{{ $variant->variant }}">{{ $variant->variant === 'default' ? 'Standard variant' : $variant->variant }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        @foreach ($questions as $question)
                            <div>
                                <label class="label" for="q-{{ $question->key }}">{{ $question->question }}</label>
                                <select id="q-{{ $question->key }}" wire:model.live="answers.{{ $question->key }}" class="input">
                                    <option value="">{{ __("Select\u2026") }}</option>
                                    @foreach ($question->options as $option)
                                        <option value="{{ $option->id }}">{{ $option->label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endforeach
                    </div>

                    @if ($estimate)
                        <div class="mt-4 rounded-xl bg-brand-50 px-4 py-3 text-sm text-brand-900">
                            Running estimate: <strong class="text-lg">{{ money($estimate['estimate']) }}</strong>
                            <span class="ml-2 text-xs">Base {{ money($estimate['base']) }} · Floor {{ money($estimate['floor']) }}</span>
                        </div>
                    @endif

                    @if (! $hasBasePrice)
                        <p class="mt-4 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-800">{{ __("We don't have a listed price for this model yet. Submit the request and our team will call you with an offer.") }}</p>
                    @endif

                    <div class="mt-5 flex items-center gap-3">
                        <button type="button" wire:click="back" class="btn-ghost btn-sm">{{ __("\u2190 Back") }}</button>
                        <button type="button" wire:click="continueToDetails" class="btn-primary">{{ __("Continue") }}</button>
                    </div>
                @endif

                @if ($step === 5)
                    <div class="rounded-2xl bg-brand-50 p-5">
                        <p class="text-sm font-medium text-brand-900">{{ __("Instant estimate") }}</p>
                        <p class="mt-1 text-3xl font-bold text-brand-800">{{ money($estimate['estimate'] ?? 0) }}</p>
                        <p class="mt-1 text-xs text-brand-900/70">{{ __("Final price confirmed after free doorstep inspection.") }}</p>
                    </div>

                    <h2 class="mt-6 text-lg font-semibold">{{ __("Pickup details") }}</h2>
                    <div class="mt-4 grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="label" for="s-name">{{ __("Your name") }}</label>
                            <input id="s-name" type="text" wire:model="sellerName" class="input">
                            @error('sellerName') <p class="error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="label" for="s-phone">{{ __("Mobile") }}</label>
                            <input id="s-phone" type="tel" maxlength="10" wire:model="sellerPhone" class="input">
                            @error('sellerPhone') <p class="error">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label class="label" for="s-address">{{ __("Pickup address") }}</label>
                            <input id="s-address" type="text" wire:model="addressLine1" class="input">
                            @error('addressLine1') <p class="error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="label" for="s-pincode">{{ __("Pincode") }}</label>
                            <input id="s-pincode" type="text" maxlength="6" wire:model="pincode" class="input">
                            @error('pincode') <p class="error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="label" for="s-date">{{ __("Pickup date") }}</label>
                            <input id="s-date" type="date" wire:model="slotDate" min="{{ now()->toDateString() }}" class="input">
                        </div>
                        <div>
                            <label class="label" for="s-slot">{{ __("Slot") }}</label>
                            <select id="s-slot" wire:model="timeSlotId" class="input">
                                <option value="">{{ __("Any time") }}</option>
                                @foreach ($slots as $slot)
                                    <option value="{{ $slot->id }}">{{ $slot->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="label" for="s-imei">{{ __("Serial \/ IMEI (optional)") }}</label>
                            <input id="s-imei" type="text" wire:model="imei" class="input">
                        </div>
                    </div>

                    <div class="mt-5 flex items-center gap-3">
                        <button type="button" wire:click="back" class="btn-ghost btn-sm">{{ __("\u2190 Back") }}</button>
                        <button type="button" wire:click="submit" class="btn-accent" wire:loading.attr="disabled">{{ __("Request free pickup") }}</button>
                    </div>
                @endif
            </div>
        @else
            <div class="card-pad mt-6 text-center">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" class="h-7 w-7"><path d="m5 13 4 4L19 7"/></svg>
                </div>
                <h2 class="mt-4 text-2xl font-bold">{{ __("Pickup requested") }}</h2>
                <p class="mt-2 text-sm text-slate-600">{{ __("Request") }} <strong>{{ $requestCode }}</strong> {{ __("is confirmed. Our agent will inspect the device and confirm the final price before payment.") }}</p>
                <div class="mt-6 flex flex-wrap justify-center gap-3">
                    <a href="{{ route('track.show', ['code' => $requestCode]) }}" class="btn-primary">{{ __("View status") }}</a>
                    <a href="{{ route('sell.index') }}" class="btn-outline">{{ __("Sell another device") }}</a>
                </div>
            </div>
        @endif
    </div>
</div>
