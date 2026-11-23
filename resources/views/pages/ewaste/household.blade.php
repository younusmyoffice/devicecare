<x-layouts.site title="Household e-waste pickup" description="Book a free household e-waste pickup. Paid by weight, instant UPI payment.">
    <div class="container-page py-8">
        <nav class="text-xs text-slate-500"><a href="{{ route('ewaste.index') }}" class="hover:underline">{{ __("E-waste") }}</a> {{ __("\/ Household") }}</nav>
        <h1 class="mt-2 text-3xl font-bold">{{ __("Household e-waste pickup") }}</h1>
        <p class="mt-2 max-w-2xl text-sm text-slate-600">We collect laptops, phones, batteries, wires, monitors and small appliances from your home. Paid by weight at the rate below.</p>

        <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_320px]">
            <div class="card overflow-hidden">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-4 py-3">{{ __("Item") }}</th><th class="px-4 py-3">{{ __("Rate") }}</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($rateCard as $row)
                            <tr><td class="px-4 py-2.5">{{ $row['name'] }}</td><td class="px-4 py-2.5 font-medium">{{ money($row['rate']) }} / {{ $row['unit'] }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <aside class="card h-fit p-5">
                <h2 class="text-base font-semibold">{{ __("Book a pickup") }}</h2>
                <p class="mt-1 text-sm text-slate-600">{{ __("Tell us what you have, pick a slot, and an agent will weigh and pay on the spot.") }}</p>
                <a href="{{ route('ewaste.schedule') }}" class="btn-accent mt-4 w-full">{{ __("Schedule pickup") }}</a>
                <ul class="mt-4 space-y-1 text-xs text-slate-500">
                    <li>{{ __("\u00b7 Free doorstep pickup") }}</li>
                    <li>{{ __("\u00b7 Instant UPI \/ cash payment") }}</li>
                    <li>{{ __("\u00b7 Certificate for data-bearing devices") }}</li>
                </ul>
            </aside>
        </div>
    </div>
</x-layouts.site>
