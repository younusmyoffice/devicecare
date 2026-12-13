<x-layouts.site :title="$city->name.' laptop repair, buyback & e-waste pickup'" :description="'Laptop repair by '.repair_service_modes_label().', plus buyback and e-waste recycling in '.$city->name.'. Serving '.$pincodeCount.' pincodes.'">
    <section class="bg-brand-900 py-10 text-white">
        <div class="container-page">
            <p class="text-xs font-semibold uppercase tracking-wide text-accent-300">{{ __("Service area") }}</p>
            <h1 class="mt-2 text-3xl font-extrabold">{{ brand('name') }} in {{ $city->name }}</h1>
            <p class="mt-2 max-w-2xl text-sm text-white/80">Repair by {{ repair_service_modes_label() }}, plus buyback and e-waste pickup across {{ $pincodeCount }} pincodes in {{ $city->name }}.</p>
            <div class="mt-5 flex flex-wrap gap-3">
                <a href="{{ route('repair.book') }}" class="btn-accent">{{ __("Book a repair") }}</a>
                @if (feature_enabled('scrap'))
                    <a href="{{ route('ewaste.schedule') }}" class="btn border border-white/30 text-white hover:bg-white/10">{{ __("Schedule pickup") }}</a>
                @endif
            </div>
        </div>
    </section>

    <div class="container-page grid gap-6 py-10 lg:grid-cols-3">
        <div class="lg:col-span-2 space-y-6">
            <div class="card-pad">
                <h2 class="text-lg font-bold">Areas we serve in {{ $city->name }}</h2>
                <div class="mt-3 flex flex-wrap gap-2">
                    @foreach ($areas as $area)
                        <a href="{{ route('locations.area', [$city, $area]) }}" class="rounded-full border border-slate-200 px-3 py-1.5 text-xs font-medium hover:border-brand-500 hover:text-brand-700">{{ $area->name }}</a>
                    @endforeach
                </div>
            </div>
            <div class="card-pad">
                <h2 class="text-lg font-bold">{{ __("Services") }}</h2>
                <div class="mt-3 grid gap-3 sm:grid-cols-2">
                    @foreach ($categories as $category)
                        <a href="{{ route('repair.category', $category) }}" class="rounded-xl bg-slate-50 px-4 py-3 text-sm font-medium hover:bg-brand-50 hover:text-brand-800">{{ $category->name }} repair</a>
                    @endforeach
                    @if (feature_enabled('buyback'))
                        <a href="{{ route('sell.index') }}" class="rounded-xl bg-slate-50 px-4 py-3 text-sm font-medium hover:bg-brand-50 hover:text-brand-800">{{ __("Sell / buyback") }}</a>
                    @endif
                    @if (feature_enabled('scrap'))
                        <a href="{{ route('ewaste.index') }}" class="rounded-xl bg-slate-50 px-4 py-3 text-sm font-medium hover:bg-brand-50 hover:text-brand-800">{{ __("E-waste pickup") }}</a>
                    @endif
                </div>
            </div>
            @if ($faqs->isNotEmpty())
                <div class="card-pad">
                    <h2 class="text-lg font-bold">FAQs for {{ $city->name }}</h2>
                    <div class="mt-3 space-y-2">
                        @foreach ($faqs as $faq)
                            <details><summary class="cursor-pointer text-sm font-medium">{{ $faq->question }}</summary><p class="mt-1 text-sm text-slate-600">{{ $faq->answer }}</p></details>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
        @if (feature_enabled('scrap'))
            <aside class="card h-fit p-5">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">{{ __("Scrap rates") }}</h2>
                <ul class="mt-3 divide-y divide-slate-100 text-sm">
                    @foreach ($rates as $rate)
                        <li class="flex justify-between py-2"><span>{{ $rate['name'] }}</span><span class="font-medium">{{ money($rate['rate']) }}/{{ $rate['unit'] }}</span></li>
                    @endforeach
                </ul>
                <a href="{{ route('scrap.rates') }}" class="mt-3 inline-flex text-xs font-semibold text-brand-700 hover:underline">{{ __("Full rate card →") }}</a>
            </aside>
        @endif
    </div>
</x-layouts.site>
