@php
    $stepLabels = [1 => 'Device', 2 => 'Brand', 3 => 'Model', 4 => 'Problem', 5 => 'Mode', 6 => 'Address', 7 => 'Slot', 8 => 'Verify'];
    if (! $requiresAddress) {
        $stepLabels[6] = 'Shop';
    }
@endphp

<div class="container-page py-6 sm:py-10">
    <div class="mx-auto max-w-4xl">
        @if ($step < 9)
            <div class="mb-6">
                <p class="text-xs font-semibold uppercase tracking-wide text-brand-700">{{ __("Repair booking") }}</p>
                <h1 class="mt-1 text-2xl font-bold sm:text-3xl">{{ feature_enabled('doorstep_repair') ? __('Book a doorstep repair') : __('Book a repair') }}</h1>
                <p class="mt-1 text-sm text-slate-600">{{ __("Upfront estimates · approval before repair · written warranty.") }}</p>
            </div>

            <ol class="mb-6 grid grid-cols-4 gap-2 sm:grid-cols-8">
                @foreach ($stepLabels as $number => $label)
                    <li class="flex flex-col items-center gap-1">
                        <span class="flex h-8 w-8 items-center justify-center rounded-full text-xs font-bold {{ $step > $number ? 'bg-brand-700 text-white' : ($step === $number ? 'bg-accent-500 text-slate-900' : 'bg-slate-100 text-slate-500') }}">{{ $number }}</span>
                        <span class="text-[10px] font-medium text-slate-500">{{ $label }}</span>
                    </li>
                @endforeach
            </ol>
        @endif

        <div class="card-pad">
            @if ($step === 1)
                <h2 class="text-lg font-semibold">{{ __("What would you like to repair?") }}</h2>
                <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3">
                    @foreach ($categories as $item)
                        <button type="button" wire:click="selectCategory({{ $item->id }})"
                                class="rounded-2xl border border-slate-200 p-4 text-left transition hover:border-brand-600 hover:bg-brand-50">
                            <img src="/images/repair/device-{{ in_array($item->slug, ['laptop', 'macbook', 'desktop'], true) ? $item->slug : 'laptop' }}.svg" alt="" width="96" height="72" class="mb-3 h-[72px] w-24 rounded-xl">
                            <span class="block text-sm font-semibold text-slate-900">{{ $item->name }}</span>
                            <span class="mt-1 block text-xs text-slate-500">{{ __("Free diagnosis") }}</span>
                        </button>
                    @endforeach
                </div>
            @endif

            @if ($step === 2)
                <h2 class="text-lg font-semibold">{{ __("Select the brand") }}</h2>
                <p class="mt-1 text-sm text-slate-600">{{ $categoryModel?->name }}</p>
                <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                    @foreach ($brands as $item)
                        <button type="button" wire:click="selectBrand({{ $item->id }})"
                                class="rounded-xl border border-slate-200 px-4 py-3 text-sm font-medium transition hover:border-brand-600 hover:bg-brand-50">
                            {{ $item->name }}
                        </button>
                    @endforeach
                </div>
                <button type="button" wire:click="back" class="btn-ghost btn-sm mt-4">{{ __("← Back") }}</button>
            @endif

            @if ($step === 3)
                <h2 class="text-lg font-semibold">{{ __("Choose your model") }}</h2>
                <p class="mt-1 text-sm text-slate-600">{{ $brandModel?->name }} {{ $categoryModel?->name }}</p>

                <div class="mt-4 max-h-80 space-y-2 overflow-y-auto pr-1">
                    @foreach ($models as $item)
                        <button type="button" wire:click="selectModel({{ $item->id }})"
                                class="flex w-full items-center justify-between rounded-xl border px-4 py-3 text-left text-sm transition {{ $modelId === $item->id ? 'border-brand-600 bg-brand-50' : 'border-slate-200 hover:border-brand-400' }}">
                            <span class="font-medium text-slate-900">{{ $item->name }}</span>
                            <span class="text-xs text-slate-500">{{ $item->year }}</span>
                        </button>
                    @endforeach
                </div>

                <label class="mt-4 flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" wire:model="unknownModel" class="rounded border-slate-300 text-brand-700">
                    I don't know my exact model
                </label>

                @error('modelId') <p class="error">{{ $message }}</p> @enderror

                <div class="mt-5 flex items-center gap-3">
                    <button type="button" wire:click="back" class="btn-ghost btn-sm">{{ __("← Back") }}</button>
                    <button type="button" wire:click="confirmModel" class="btn-primary">{{ __("Continue") }}</button>
                </div>
            @endif

            @if ($step === 4)
                <h2 class="text-lg font-semibold">{{ __("What's the problem?") }}</h2>
                <p class="mt-1 text-sm text-slate-600">
                    {{ $deviceModel?->fullName() ?? ($brandModel?->name.' device') }} · {{ __('Select all that apply. The final price is set by a written quote after diagnosis.') }}
                </p>

                <div class="mt-4 grid gap-2 sm:grid-cols-2">
                    @foreach ($services as $service)
                        @php $price = $servicePrices[$service->id] ?? ['min' => 0, 'max' => 0]; @endphp
                        <button type="button" wire:click="toggleService({{ $service->id }})"
                                class="flex items-start justify-between gap-3 rounded-xl border px-4 py-3 text-left transition {{ in_array($service->id, $serviceIds, true) ? 'border-brand-600 bg-brand-50' : 'border-slate-200 hover:border-brand-400' }}">
                            <span class="flex items-start gap-3">
                                <img src="{{ $service->imageUrl() }}" alt="" width="48" height="36" loading="lazy" class="h-9 w-12 shrink-0 rounded-lg">
                                <span>
                                <span class="block text-sm font-medium text-slate-900">{{ $service->name }}</span>
                                <span class="mt-0.5 block text-xs text-slate-500">
                                    {{ $service->warranty_days > 0 ? __(':days-day warranty', ['days' => $service->warranty_days]) : __('No repair charge') }}
                                    @if ($service->turnaround) · {{ $service->turnaround }} @endif
                                </span>
                                </span>
                            </span>
                            <span class="whitespace-nowrap text-xs font-semibold text-brand-700">
                                {{ $price['min'] > 0 ? money($price['min']).'+' : __('Free') }}
                            </span>
                        </button>
                    @endforeach
                </div>

                @error('serviceIds') <p class="error mt-2">{{ $message }}</p> @enderror

                <div class="mt-5 rounded-xl bg-slate-50 p-4 text-sm">
                    <span class="font-medium text-slate-700">{{ __("Estimated total:") }}</span>
                    <span class="font-bold text-brand-800">{{ money($estimate['min']) }} – {{ money($estimate['max']) }}</span>
                    <span class="ml-2 text-xs text-slate-500">{{ __("Final quote after free diagnosis") }}</span>
                </div>

                <div class="mt-5 flex items-center gap-3">
                    <button type="button" wire:click="back" class="btn-ghost btn-sm">{{ __("← Back") }}</button>
                    <button type="button" wire:click="continueToMode" class="btn-primary">{{ __("Continue") }}</button>
                </div>
            @endif

            @if ($step === 5)
                <h2 class="text-lg font-semibold">{{ __("How should we repair it?") }}</h2>
                <div class="mt-4 grid gap-3">
                    @foreach ($modes as $mode)
                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border px-4 py-3 border-slate-200 transition has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50">
                            <input type="radio" wire:model="serviceMode" value="{{ $mode->value }}" class="mt-1 border-slate-300 text-brand-700">
                            <span>
                                <span class="block text-sm font-semibold text-slate-900">{{ __($mode->label()) }}</span>
                                <span class="block text-xs text-slate-500">
                                    {{ $mode->value === 'doorstep' ? __('Technician visits your home or office.') : ($mode->value === 'pickup_drop' ? __('Our staff pick up the device and return it after repair.') : __('Bring the device to our Bengaluru shop.')) }}
                                </span>
                            </span>
                        </label>
                    @endforeach
                </div>

                <div class="mt-5 flex items-center gap-3">
                    <button type="button" wire:click="back" class="btn-ghost btn-sm">{{ __("← Back") }}</button>
                    <button type="button" wire:click="continueToAddress" class="btn-primary">{{ __("Continue") }}</button>
                </div>
            @endif

            @if ($step === 6)
                @if ($pickupNotice)
                    <div class="mb-4 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-800">{{ __($pickupNotice) }}</div>
                @endif

                @if ($requiresAddress)
                    <h2 class="text-lg font-semibold">{{ __("Where should we collect the device?") }}</h2>

                    @if ($serviceMode === 'pickup_drop')
                        <p class="mt-2 text-sm text-slate-600">
                            {{ __("Pickup and drop charge:") }}
                            <strong>{{ $pickupCharge > 0 ? money($pickupCharge) : __('Free') }}</strong>
                        </p>
                    @endif

                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="label" for="pincode">{{ __("Pincode") }}</label>
                            <div class="flex gap-2">
                                <input id="pincode" type="text" inputmode="numeric" maxlength="6" wire:model="pincode" class="input" placeholder="560001">
                                <button type="button" wire:click="checkPincode" class="btn-outline btn-sm whitespace-nowrap">{{ __("Check") }}</button>
                            </div>
                            @error('pincode') <p class="error">{{ $message }}</p> @enderror
                            @if ($serviceable)
                                <p class="mt-1 text-xs font-medium text-emerald-700">{{ __("✓ We serve this pincode") }}</p>
                            @endif
                        </div>
                        <div>
                            <label class="label" for="address1">{{ __("Address line 1") }}</label>
                            <input id="address1" type="text" wire:model="addressLine1" class="input" placeholder="Flat / house no, street">
                            @error('addressLine1') <p class="error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="label" for="address2">{{ __("Address line 2") }}</label>
                            <input id="address2" type="text" wire:model="addressLine2" class="input" placeholder="Area (optional)">
                        </div>
                        <div>
                            <label class="label" for="landmark">{{ __("Landmark") }}</label>
                            <input id="landmark" type="text" wire:model="landmark" class="input" placeholder="Near… (optional)">
                        </div>
                    </div>
                @else
                    <h2 class="text-lg font-semibold">{{ __("Visit our shop") }}</h2>
                    <div class="mt-4 rounded-xl bg-slate-50 p-4 text-sm text-slate-700">
                        <p class="font-semibold text-slate-900">{{ brand('address') }}</p>
                        @if (setting('brand.hours'))<p class="mt-1">{{ setting('brand.hours') }}</p>@endif
                        <p class="mt-3">{{ __("Bring the device and charger. We will inspect it and share a written quote before any repair starts.") }}</p>
                    </div>
                @endif

                <div class="mt-5 flex items-center gap-3">
                    <button type="button" wire:click="back" class="btn-ghost btn-sm">{{ __("← Back") }}</button>
                    <button type="button" wire:click="continueToSlot" class="btn-primary">{{ __("Continue") }}</button>
                </div>
            @endif

            @if ($step === 7)
                <h2 class="text-lg font-semibold">{{ __("Pick a date and time") }}</h2>

                <div class="mt-4">
                    <label class="label" for="slotDate">{{ __("Preferred date") }}</label>
                    <input id="slotDate" type="date" wire:model="slotDate" min="{{ now()->toDateString() }}" max="{{ now()->addDays(14)->toDateString() }}" class="input max-w-xs">
                    <p class="mt-1 text-xs text-slate-500">{{ __('Shop hours: :hours. Closed on Sunday.', ['hours' => $shopHours]) }}</p>
                    @error('slotDate') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div class="mt-4">
                    <span class="label">{{ __("Time slot") }}</span>
                    <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                        @foreach ($slots as $slot)
                            <label class="cursor-pointer rounded-xl border px-3 py-2 text-sm focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-brand-800 border-slate-200 transition has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50 has-[:checked]:font-semibold">
                                <input type="radio" wire:model="timeSlotId" value="{{ $slot->id }}" class="sr-only">
                                {{ $slot->label() }}
                            </label>
                        @endforeach
                    </div>
                    @error('timeSlotId') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div class="mt-5 flex items-center gap-3">
                    <button type="button" wire:click="back" class="btn-ghost btn-sm">{{ __("← Back") }}</button>
                    <button type="button" wire:click="continueToVerify" class="btn-primary">{{ __("Continue") }}</button>
                </div>
            @endif

            @if ($step === 8)
                <h2 class="text-lg font-semibold">{{ $emailOtp ? __('Verify your email') : __('Verify your mobile number') }}</h2>
                <p class="mt-1 text-sm text-slate-600">{{ __('Enter the six-digit code to confirm your booking.') }}</p>
                @if ($emailOtp)
                    <label class="label mt-3" for="booking-email">{{ __('Email address') }}</label>
                    <input id="booking-email" type="email" autocomplete="email" wire:model="email" class="input" @readonly(auth()->user()?->email)>
                    @error('email') <p class="error">{{ $message }}</p> @enderror
                @endif
                @if ($serviceMode === 'pickup_drop')
                    <p class="mt-2 text-sm text-slate-700">
                        {{ __("Pickup and drop charge:") }}
                        <strong>{{ $pickupCharge > 0 ? money($pickupCharge) : __('Free') }}</strong>
                    </p>
                @endif

                @if (session('otp_sent'))
                    <div class="mt-3 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('otp_sent') }}</div>
                @endif

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label" for="name">{{ __("Your name") }}</label>
                        <input id="name" type="text" wire:model="name" class="input" autocomplete="name">
                        @error('name') <p class="error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label" for="phone">{{ __("Mobile number") }}</label>
                        <input id="phone" type="tel" inputmode="numeric" maxlength="10" wire:model="phone" class="input" placeholder="10-digit mobile">
                        @error('phone') <p class="error">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="mt-4">
                    @if (! $otpSent)
                        <button type="button" wire:click="sendOtp" class="btn-outline">{{ __("Send OTP") }}</button>
                    @else
                        <label class="label" for="otp">{{ __("Enter OTP") }}</label>
                        <div class="flex max-w-sm gap-2">
                            <input id="otp" type="text" inputmode="numeric" maxlength="6" wire:model="otp" class="input tracking-[0.4em]">
                            <button type="button" wire:click="sendOtp" class="btn-ghost btn-sm whitespace-nowrap">{{ __("Resend") }}</button>
                        </div>
                        @error('otp') <p class="error">{{ $message }}</p> @enderror
                    @endif
                </div>

                <div class="mt-4">
                    <label class="label" for="notes">{{ __("Anything else we should know?") }}</label>
                    <textarea id="notes" wire:model="notes" rows="3" class="input" placeholder="Damage details, data backup request, buzzer instructions…"></textarea>
                </div>

                <div class="mt-5 flex items-center gap-3">
                    <button type="button" wire:click="back" class="btn-ghost btn-sm">{{ __("← Back") }}</button>
                    <button type="button" wire:click="book" class="btn-accent" wire:loading.attr="disabled" wire:target="book">
                        <span wire:loading.remove wire:target="book">{{ __("Confirm booking") }}</span>
                        <span wire:loading wire:target="book">{{ __("Booking…") }}</span>
                    </button>
                </div>

                <p class="mt-3 text-xs text-slate-500">
                    {{ __("By confirming, you agree to our") }}
                    <a href="{{ route('pages.show', 'terms') }}" class="link" target="_blank" rel="noopener">{{ __("Terms of Service") }}</a>
                    {{ __("and") }}
                    <a href="{{ route('pages.show', 'privacy-policy') }}" class="link" target="_blank" rel="noopener">{{ __("Privacy Policy") }}</a>.
                </p>
            @endif

            @if ($step === 9)
                <div class="text-center">
                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" class="h-7 w-7" aria-hidden="true"><path d="m5 13 4 4L19 7"/></svg>
                    </div>
                    <h2 class="mt-4 text-2xl font-bold">{{ __("Booking confirmed") }}</h2>
                    <p class="mt-2 text-sm text-slate-600">{{ __("Your repair request") }} <strong class="text-slate-900">{{ $bookingCode }}</strong> {{ __("is in. Our team will call you shortly to confirm the booking.") }}</p>

                    <div class="mx-auto mt-6 max-w-sm rounded-2xl bg-slate-50 p-5 text-left text-sm">
                        <p class="flex justify-between"><span class="text-slate-500">{{ __("Booking code") }}</span><span class="font-semibold">{{ $bookingCode }}</span></p>
                        <p class="mt-2 flex justify-between"><span class="text-slate-500">{{ __("Slot") }}</span><span class="font-semibold">{{ $slotDate }} · {{ $slots->firstWhere('id', $timeSlotId)?->label() }}</span></p>
                        <p class="mt-2 flex justify-between"><span class="text-slate-500">{{ __("Track") }}</span><a href="{{ route('track.show', ['code' => $bookingCode]) }}" class="link">{{ __("View timeline") }}</a></p>
                    </div>

                    <div class="mt-6 flex flex-wrap justify-center gap-3">
                        <a href="{{ route('track.show', ['code' => $bookingCode]) }}" class="btn-primary">{{ __("Track my repair") }}</a>
                        <a href="{{ route('account.dashboard') }}" class="btn-outline">{{ __("Go to my account") }}</a>
                    </div>
                </div>
            @endif
        </div>

        @if ($step < 9)
            <p class="mt-4 text-center text-xs text-slate-500">{{ __("No advance payment. Pay after the repair is approved and completed.") }}</p>
        @endif
    </div>
</div>
