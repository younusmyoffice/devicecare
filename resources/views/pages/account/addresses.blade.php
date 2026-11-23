<x-layouts.site title="My addresses" noindex>
    <div class="container-page grid gap-6 py-8 lg:grid-cols-[240px_1fr]">
        <x-site.account-nav />
        <div>
            <h1 class="text-2xl font-bold">{{ __("My addresses") }}</h1>
            @if (session('status'))<div class="mt-3 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('status') }}</div>@endif
            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                @foreach ($addresses as $address)
                    <div class="card p-4 text-sm">
                        <div class="flex justify-between gap-2">
                            <p class="font-semibold">{{ $address->label }} — {{ $address->name }}</p>
                            @if ($address->is_default)<span class="text-[10px] font-semibold uppercase text-brand-700">{{ __("Default") }}</span>@endif
                        </div>
                        <p class="mt-1 text-xs text-slate-600">{{ $address->line1 }}{{ $address->line2 ? ', '.$address->line2 : '' }}</p>
                        <p class="text-xs text-slate-600">{{ $address->city?->name }} — {{ $address->pincode }} · {{ $address->phone }}</p>
                        <form method="POST" action="{{ route('account.addresses.delete', $address) }}" class="mt-2">@csrf<button class="text-xs text-slate-400 hover:text-rose-600">{{ __("Remove") }}</button></form>
                    </div>
                @endforeach
            </div>

            <form method="POST" action="{{ route('account.addresses.store') }}" class="card-pad mt-6">
                @csrf
                <h2 class="text-lg font-bold">{{ __("Add an address") }}</h2>
                <div class="mt-3 grid gap-3 sm:grid-cols-2">
                    <div><label class="label" for="a-label">{{ __("Label") }}</label><input id="a-label" name="label" class="input" required placeholder="Home / Office"></div>
                    <div><label class="label" for="a-name">{{ __("Full name") }}</label><input id="a-name" name="name" class="input" required value="{{ old('name', auth()->user()->name) }}"></div>
                    <div><label class="label" for="a-phone">{{ __("Mobile") }}</label><input id="a-phone" name="phone" maxlength="10" class="input" required value="{{ old('phone', auth()->user()->phone) }}"></div>
                    <div><label class="label" for="a-city">{{ __("City") }}</label><select id="a-city" name="city_id" class="input">@foreach ($cities as $city)<option value="{{ $city->id }}">{{ $city->name }}</option>@endforeach</select></div>
                    <div class="sm:col-span-2"><label class="label" for="a-line1">{{ __("Address") }}</label><input id="a-line1" name="line1" class="input" required value="{{ old('line1') }}"></div>
                    <div><label class="label" for="a-line2">{{ __("Area") }}</label><input id="a-line2" name="line2" class="input" value="{{ old('line2') }}"></div>
                    <div><label class="label" for="a-pin">{{ __("Pincode") }}</label><input id="a-pin" name="pincode" maxlength="6" class="input" required value="{{ old('pincode') }}"></div>
                    <label class="flex items-center gap-2 text-sm sm:col-span-2"><input type="checkbox" name="is_default" value="1" class="rounded border-slate-300 text-brand-700"> {{ __("Set as default address") }}</label>
                </div>
                <button class="btn-primary mt-3">{{ __("Save address") }}</button>
            </form>
        </div>
    </div>
</x-layouts.site>
