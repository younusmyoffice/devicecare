<div class="container-page py-12">
    <div class="mx-auto max-w-md">
        <div class="text-center">
            <h1 class="text-2xl font-bold">{{ __("Login or create your account") }}</h1>
            <p class="mt-2 text-sm text-slate-600">{{ __("Sign in with email or mobile. One code for repairs, orders, AMC and support.") }}</p>
        </div>

        <div class="card-pad mt-6">
            @if (session('status'))
                <div class="mb-4 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('status') }}</div>
            @endif

            @if (! $otpSent)
                <div class="space-y-4">
                    <div>
                        <label class="label" for="email">{{ __("Email address") }}</label>
                        <input id="email" type="email" wire:model="email" class="input" placeholder="you@example.com" autocomplete="email" autofocus>
                        @error('email') <p class="error">{{ $message }}</p> @enderror
                    </div>

                    <p class="text-center text-xs text-slate-500">{{ __("or") }}</p>

                    <div>
                        <label class="label" for="phone">{{ __("Mobile number (optional if you use email)") }}</label>
                        <input id="phone" type="tel" inputmode="numeric" maxlength="10" wire:model="phone" class="input" placeholder="10-digit mobile number" autocomplete="tel">
                        @error('phone') <p class="error">{{ $message }}</p> @enderror
                    </div>

                    <button type="button" wire:click="sendOtp" class="btn-primary w-full" wire:loading.attr="disabled">
                        <span wire:loading.remove>{{ __("Send OTP") }}</span>
                        <span wire:loading>{{ __("Sending…") }}</span>
                    </button>
                </div>
            @else
                <div>
                    <p class="text-sm text-slate-600">
                        {{ __("Enter the 6-digit OTP sent to") }}
                        <strong>{{ $channel === 'email' ? $email : '+91 '.$phone }}</strong>.
                    </p>

                    <label class="label mt-4" for="otp">{{ __("OTP") }}</label>
                    <input id="otp" type="text" inputmode="numeric" maxlength="6" wire:model="otp" class="input tracking-[0.4em]" autofocus>
                    @error('otp') <p class="error">{{ $message }}</p> @enderror

                    <label class="label mt-4" for="name">{{ __("Your name (for new accounts)") }}</label>
                    <input id="name" type="text" wire:model="name" class="input" placeholder="Full name" autocomplete="name">

                    <button type="button" wire:click="verify" class="btn-primary mt-4 w-full" wire:loading.attr="disabled">
                        <span wire:loading.remove>Verify &amp; login</span>
                        <span wire:loading>{{ __("Verifying…") }}</span>
                    </button>

                    <button type="button" wire:click="$set('otpSent', false)" class="btn-ghost btn-sm mt-2 w-full">{{ __("Change email or number") }}</button>
                </div>
            @endif

            <p class="mt-5 text-center text-xs text-slate-500">
                By continuing you agree to our <a href="{{ route('pages.show', 'terms') }}" class="link">{{ __("Terms") }}</a> and
                <a href="{{ route('pages.show', 'privacy-policy') }}" class="link">{{ __("Privacy Policy") }}</a>.
            </p>
        </div>

        <div class="mt-6 rounded-2xl bg-slate-50 p-4 text-center text-xs text-slate-500">
            Staff? Sign in at <a href="/admin" class="link">{{ __("/admin") }}</a>, <a href="/technician" class="link">{{ __("/technician") }}</a> {{ __("or") }} <a href="/agent" class="link">{{ __("/agent") }}</a>.
        </div>
    </div>
</div>
