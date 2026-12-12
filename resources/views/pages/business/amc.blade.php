<x-layouts.site :title="$plan->name.' — AMC for business'" description="Annual maintenance contract for {{ $plan->name }} with {{ $plan->features ? count($plan->features) : 0 }} inclusions.">
    <section class="bg-brand-900 py-10 text-white">
        <div class="container-page">
            <p class="text-xs font-semibold uppercase tracking-wide text-brand-200">{{ __("Annual maintenance contract") }}</p>
            <h1 class="mt-1 text-2xl font-bold sm:text-3xl">{{ $plan->name }}</h1>
            <p class="mt-2 max-w-2xl text-sm text-brand-100">{{ $plan->description }}</p>
        </div>
    </section>

    <div class="container-page grid gap-6 py-8 lg:grid-cols-[1fr_360px]">
        <div class="card-pad">
            <h2 class="text-lg font-bold">{{ __("Company details") }}</h2>
            <p class="mt-1 text-sm text-slate-600">{{ __("We will issue the contract and schedule the first preventive visit within 3 working days.") }}</p>

            @if ($errors->any())
                <div class="mt-3 rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-700">
                    <ul class="list-disc pl-4">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif

            <form method="POST" action="{{ route('business.amc.store', $plan->slug) }}" class="mt-4 grid gap-3 sm:grid-cols-2">
                @csrf
                <div class="sm:col-span-2">
                    <label class="label" for="company">{{ __("Company name") }}</label>
                    <input id="company" name="company_name" class="input" required value="{{ old('company_name', auth()->user()?->company_name) }}">
                </div>
                @if (gst_registered())
                    <div>
                        <label class="label" for="gstin">{{ __("GSTIN (optional)") }}</label>
                        <input id="gstin" name="gstin" class="input uppercase" maxlength="20" value="{{ old('gstin', auth()->user()?->gstin) }}">
                    </div>
                @endif
                <div>
                    <label class="label" for="devices">{{ __("Number of devices") }}</label>
                    <input id="devices" name="devices_count" type="number" min="{{ max(1, $plan->min_devices) }}" max="500" class="input" required value="{{ old('devices_count', max(1, $plan->min_devices)) }}">
                    <p class="mt-1 text-xs text-slate-500">Minimum {{ max(1, $plan->min_devices) }} devices.</p>
                </div>
                <div class="sm:col-span-2">
                    <label class="label" for="notes">{{ __("Anything we should know?") }}</label>
                    <textarea id="notes" name="notes" rows="3" class="input">{{ old('notes') }}</textarea>
                </div>
                <div class="sm:col-span-2">
                    @auth
                        <button class="btn btn-primary w-full sm:w-auto">Confirm AMC — {{ money($plan->price_per_device * max(1, $plan->min_devices)) }}+</button>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-primary">{{ __("Sign in to purchase") }}</a>
                    @endauth
                    <p class="mt-2 text-xs text-slate-500">Billed per device for {{ $plan->duration_months }} months.@if (gst_registered()) GST extra as applicable.@endif</p>
                </div>
            </form>
        </div>

        <aside class="card-pad h-fit">
            <p class="text-sm font-semibold text-slate-500">{{ __("Plan summary") }}</p>
            <p class="mt-2 text-2xl font-bold text-brand-700">{{ money($plan->price_per_device) }}<span class="text-sm font-medium text-slate-500"> {{ __("/ device") }}</span></p>
            <p class="text-sm text-slate-600">{{ $plan->duration_months }} months · min {{ max(1, $plan->min_devices) }} devices</p>
            @if ($plan->features)
                <ul class="mt-4 grid gap-2 text-sm text-slate-700">
                    @foreach ($plan->features as $feature)
                        <li class="flex gap-2"><span class="text-brand-600">✓</span>{{ $feature }}</li>
                    @endforeach
                </ul>
            @endif
            <p class="mt-4 text-xs text-slate-500">{{ __("Every contract includes a named account manager and priority repair slots.") }}</p>
        </aside>
    </div>
</x-layouts.site>
