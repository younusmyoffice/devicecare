<x-layouts.site title="Become a DeviceCare partner" description="Partner with DeviceCare as a technician, pickup agent or store partner.">
    <div class="container-page grid gap-8 py-10 lg:grid-cols-2">
        <div>
            <h1 class="text-3xl font-bold">{{ __("Become a partner") }}</h1>
            <p class="mt-2 text-sm text-slate-600">We're expanding across India. If you're a technician, a pickup operator or run a computer store, we'd like to work with you.</p>
            <div class="mt-5 space-y-3">
                @foreach ($types as $type)
                    <div class="card p-4">
                        <p class="text-sm font-semibold">{{ $type->label() }}</p>
                        <p class="mt-1 text-xs text-slate-600">{{ __("Steady jobs, training and a transparent payout structure.") }}</p>
                    </div>
                @endforeach
            </div>
        </div>
        <div class="card-pad">
            <h2 class="text-lg font-bold">{{ __("Apply") }}</h2>
            @if (session('status'))
                <div class="mt-3 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('status') }}</div>
            @endif
            <form method="POST" action="{{ route('partner.store') }}" class="mt-4 grid gap-3 sm:grid-cols-2">
                @csrf
                <div><label class="label" for="p-name">{{ __("Name") }}</label><input id="p-name" name="name" class="input" required value="{{ old('name') }}">@error('name')<p class="error">{{ $message }}</p>@enderror</div>
                <div><label class="label" for="p-phone">{{ __("Mobile") }}</label><input id="p-phone" name="phone" maxlength="10" class="input" required value="{{ old('phone') }}">@error('phone')<p class="error">{{ $message }}</p>@enderror</div>
                <div><label class="label" for="p-email">{{ __("Email") }}</label><input id="p-email" type="email" name="email" class="input" value="{{ old('email') }}"></div>
                <div>
                    <label class="label" for="p-type">{{ __("Partner type") }}</label>
                    <select id="p-type" name="type" class="input">
                        @foreach ($types as $type)
                            <option value="{{ $type->value }}">{{ $type->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label" for="p-city">{{ __("City") }}</label>
                    <select id="p-city" name="city_id" class="input">
                        @foreach ($cities as $city)
                            <option value="{{ $city->id }}">{{ $city->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div><label class="label" for="p-exp">{{ __("Experience") }}</label><input id="p-exp" name="experience" class="input" placeholder="e.g. 5 years" value="{{ old('experience') }}"></div>
                <div class="sm:col-span-2"><label class="label" for="p-msg">{{ __("Tell us about yourself") }}</label><textarea id="p-msg" name="message" rows="3" class="input">{{ old('message') }}</textarea></div>
                <div class="sm:col-span-2"><button class="btn-primary">{{ __("Submit application") }}</button></div>
            </form>
        </div>
    </div>
</x-layouts.site>
