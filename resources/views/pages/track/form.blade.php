<x-layouts.site :title="__('Track your booking')" :description="__('Enter your booking code and the mobile number used while booking.')">
    <div class="container-page py-12">
        <div class="mx-auto max-w-md">
            <h1 class="text-2xl font-bold">{{ __("Track your booking") }}</h1>
            <p class="mt-2 text-sm text-slate-600">{{ __("Enter your booking code and the mobile number used while booking.") }}</p>
            <form method="POST" action="{{ route('track.lookup') }}" class="card-pad mt-5 space-y-3">
                @csrf
                <div><label class="label" for="t-code">{{ __("Booking code") }}</label><input id="t-code" name="code" class="input uppercase" required value="{{ old('code') }}" placeholder="RPR-2026-000123">@error('code')<p class="error">{{ $message }}</p>@enderror</div>
                <div><label class="label" for="t-phone">{{ __("Mobile number") }}</label><input id="t-phone" name="phone" maxlength="10" class="input" required value="{{ old('phone') }}">@error('phone')<p class="error">{{ $message }}</p>@enderror</div>
                <button class="btn-primary w-full">{{ __("Track") }}</button>
            </form>
            <p class="mt-3 text-center text-xs text-slate-500">{{ __("Signed in?") }} <a href="{{ route('account.dashboard') }}" class="font-semibold text-brand-700 hover:underline">{{ __("Open your account") }}</a>.</p>
        </div>
    </div>
</x-layouts.site>
