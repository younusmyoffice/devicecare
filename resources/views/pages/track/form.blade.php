<x-layouts.site title="Track your booking" description="Track a DeviceCare repair, order, buyback or scrap pickup.">
    <div class="container-page py-12">
        <div class="mx-auto max-w-md">
            <h1 class="text-2xl font-bold">Track your booking</h1>
            <p class="mt-2 text-sm text-slate-600">Enter your code (RPR-, ORD-, SEL- or SCR-) and the mobile number used while booking.</p>
            <form method="POST" action="{{ route('track.lookup') }}" class="card-pad mt-5 space-y-3">
                @csrf
                <div><label class="label" for="t-code">Booking code</label><input id="t-code" name="code" class="input uppercase" required value="{{ old('code') }}" placeholder="RPR-2026-000123">@error('code')<p class="error">{{ $message }}</p>@enderror</div>
                <div><label class="label" for="t-phone">Mobile number</label><input id="t-phone" name="phone" maxlength="10" class="input" required value="{{ old('phone') }}">@error('phone')<p class="error">{{ $message }}</p>@enderror</div>
                <button class="btn-primary w-full">Track</button>
            </form>
            <p class="mt-3 text-center text-xs text-slate-500">Signed in? <a href="{{ route('account.dashboard') }}" class="font-semibold text-brand-700 hover:underline">Open your account</a>.</p>
        </div>
    </div>
</x-layouts.site>
