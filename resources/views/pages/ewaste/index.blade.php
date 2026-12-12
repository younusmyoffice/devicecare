<x-layouts.site title="E-waste pickup & laptop scrap recycling" description="Doorstep e-waste pickup with instant payment by weight. Certified recycling and data destruction certificates.">
    <section class="bg-brand-900 py-12 text-white">
        <div class="container-page">
            <p class="text-xs font-semibold uppercase tracking-wide text-accent-300">{{ __("E-waste") }}</p>
            <h1 class="mt-2 text-3xl font-extrabold sm:text-4xl">{{ __("Turn old electronics into cash") }}</h1>
            <p class="mt-3 max-w-2xl text-sm text-white/80">Laptops, batteries, cables, printers, monitors and more. We weigh on site, pay instantly, and recycle through certified partners — with a data-destruction certificate for businesses.</p>
            <div class="mt-6 flex flex-wrap gap-3">
                <a href="{{ route('ewaste.schedule') }}" class="btn-accent">{{ __("Schedule free pickup") }}</a>
                <a href="{{ route('scrap.rates') }}" class="btn border border-white/30 text-white hover:bg-white/10">{{ __("View rates") }}</a>
            </div>
        </div>
    </section>

    <section class="container-page py-10">
        <div class="grid gap-4 sm:grid-cols-3">
            @foreach ([['Household pickup', 'Old laptops, phones, chargers, batteries and appliances.', route('ewaste.household')], ['Business recycling', 'Bulk IT asset disposal with '.(gst_registered() ? 'GST invoicing' : 'invoicing').' and certificates.', route('ewaste.business')], ['Data destruction', 'NAPSI-style certified data wipe with audit documentation.', route('ewaste.data-destruction')]] as [$title, $copy, $link])
                <a href="{{ $link }}" class="card p-5 hover:border-brand-500">
                    <h2 class="text-base font-semibold">{{ $title }}</h2>
                    <p class="mt-1 text-sm text-slate-600">{{ $copy }}</p>
                    <span class="mt-3 inline-flex text-xs font-semibold text-brand-700">{{ __("Learn more →") }}</span>
                </a>
            @endforeach
        </div>
    </section>

    <section class="bg-slate-50 py-10">
        <div class="container-page">
            <h2 class="text-xl font-bold">{{ __("Today's scrap rates") }}</h2>
            <p class="mt-1 text-sm text-slate-600">{{ __("Indicative rates. Final payout is based on actual weight and condition at pickup.") }}</p>
            <div class="card mt-4 overflow-hidden">
                <table class="w-full text-sm">
                    <thead class="bg-white text-left text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-4 py-3">{{ __("Item") }}</th><th class="px-4 py-3">{{ __("Rate") }}</th></tr></thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($items as $item)
                            <tr><td class="px-4 py-2.5">{{ $item['name'] }}</td><td class="px-4 py-2.5 font-medium">{{ money($item['rate']) }} / {{ $item['unit'] }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <a href="{{ route('scrap.rates') }}" class="mt-3 inline-flex text-sm font-semibold text-brand-700 hover:underline">{{ __("Full rate card →") }}</a>
        </div>
    </section>
</x-layouts.site>
