<x-layouts.site title="{{ feature_enabled('scrap') ? 'IT AMC & bulk IT recycling for business' : 'Annual maintenance contracts for business' }}" description="Annual maintenance contracts and priority repairs for business devices across India.">
    <section class="bg-brand-900 py-12 text-white">
        <div class="container-page">
            <p class="text-xs font-semibold uppercase tracking-wide text-accent-300">{{ __("Business solutions") }}</p>
            <h1 class="mt-2 text-3xl font-extrabold sm:text-4xl">{{ feature_enabled('scrap') ? __("IT hardware, managed") : __("Keep your team's devices working") }}</h1>
            <p class="mt-3 max-w-2xl text-sm text-white/80">
                @if (feature_enabled('amc'))
                    Annual maintenance contracts with preventive visits and priority repair support for your office devices.
                @endif
                @if (feature_enabled('scrap'))
                    {{ feature_enabled('amc') ? 'We also handle bulk buyback of old fleets and certified e-waste recycling under one vendor.' : 'Bulk buyback of old fleets and certified e-waste recycling.' }}
                @endif
            </p>
            <div class="mt-6 flex flex-wrap gap-3">
                <a href="#enquiry" class="btn-accent">{{ __("Talk to sales") }}</a>
                @if (feature_enabled('scrap'))
                    <a href="{{ route('ewaste.business') }}" class="btn border border-white/30 text-white hover:bg-white/10">{{ __("Bulk disposal") }}</a>
                @endif
            </div>
        </div>
    </section>

    <section class="container-page py-10">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @php
                $solutions = [];
                if (feature_enabled('amc')) { $solutions[] = ['AMC', 'Preventive maintenance and priority repairs for office devices.']; }
                if (feature_enabled('scrap')) {
                    $solutions[] = ['Buyback', 'Market-linked buyback for retiring fleets.'];
                    $solutions[] = ['Recycling', 'EPR-aligned disposal with certificates.'];
                }
            @endphp
            @foreach ($solutions as $item)
                <div class="card p-5"><h2 class="text-base font-semibold">{{ $item[0] }}</h2><p class="mt-1 text-sm text-slate-600">{{ $item[1] }}</p></div>
            @endforeach
        </div>
    </section>

    @if ($plans->isNotEmpty())
        <section class="bg-slate-50 py-10">
            <div class="container-page">
                <h2 class="text-xl font-bold">{{ __("AMC plans") }}</h2>
                <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($plans as $plan)
                        <div class="card p-5">
                            <p class="font-semibold">{{ $plan->name }}</p>
                            <p class="mt-1 text-xs text-slate-600">{{ $plan->description }}</p>
                            <p class="mt-3 text-lg font-bold text-brand-700">{{ money($plan->price_per_device) }}</p>
                            <a href="{{ route('business.amc', $plan->slug) }}" class="btn btn-secondary mt-3 w-full">View & buy</a>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section id="enquiry" class="container-page py-10">
        <div class="mx-auto max-w-2xl card-pad">
            <h2 class="text-lg font-bold">{{ __("Request a callback") }}</h2>
            @if (session('status'))
                <div class="mt-3 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('status') }}</div>
            @endif
            <form method="POST" action="{{ route('business.enquiry') }}" class="mt-4 grid gap-3 sm:grid-cols-2">
                @csrf
                <div>
                    <label class="label" for="e-type">{{ __("Requirement") }}</label>
                    <select id="e-type" name="type" class="input">
                        @foreach ($types as $type)
                            <option value="{{ $type->value }}">{{ $type->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div><label class="label" for="e-name">{{ __("Your name") }}</label><input id="e-name" name="name" class="input" required value="{{ old('name') }}">@error('name')<p class="error">{{ $message }}</p>@enderror</div>
                <div><label class="label" for="e-company">{{ __("Company") }}</label><input id="e-company" name="company" class="input" value="{{ old('company') }}"></div>
                <div><label class="label" for="e-phone">{{ __("Phone") }}</label><input id="e-phone" name="phone" maxlength="10" class="input" required value="{{ old('phone') }}">@error('phone')<p class="error">{{ $message }}</p>@enderror</div>
                <div class="sm:col-span-2"><label class="label" for="e-email">{{ __("Work email") }}</label><input id="e-email" type="email" name="email" class="input" value="{{ old('email') }}"></div>
                <div class="sm:col-span-2"><label class="label" for="e-message">{{ __("What do you need?") }}</label><textarea id="e-message" name="message" rows="3" class="input">{{ old('message') }}</textarea></div>
                <div class="sm:col-span-2"><button class="btn-primary">{{ __("Request callback") }}</button></div>
            </form>
        </div>
    </section>
</x-layouts.site>
