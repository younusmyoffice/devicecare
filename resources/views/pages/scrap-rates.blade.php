<x-layouts.site title="Scrap rates for laptops, batteries and e-waste" description="Live-ish scrap rates by weight for laptops, batteries, cables, monitors and more. Paid instantly on pickup.">
    <div class="container-page py-8">
        <nav class="text-xs text-slate-500"><a href="{{ route('ewaste.index') }}" class="hover:underline">{{ __("E-waste") }}</a> {{ __("\/ Rates") }}</nav>
        <div class="mt-2 flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-3xl font-bold">{{ __("Scrap rate card") }}</h1>
                <p class="mt-1 text-sm text-slate-600">Rates for {{ $city?->name ?? 'Bengaluru' }} · updated {{ $lastUpdated ? \Illuminate\Support\Carbon::parse($lastUpdated)->format('d M Y') : 'recently' }}</p>
            </div>
            <a href="{{ route('ewaste.schedule') }}" class="btn-primary btn-sm">{{ __("Schedule pickup") }}</a>
        </div>

        <div class="mt-6 grid gap-4 sm:grid-cols-2">
            @foreach ($rateCard as $category => $rows)
                <div class="card overflow-hidden">
                    <div class="border-b border-slate-100 bg-slate-50 px-4 py-2 text-xs font-semibold uppercase tracking-wide text-slate-600">{{ $category }}</div>
                    <table class="w-full text-sm">
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($rows as $row)
                                <tr><td class="px-4 py-2.5">{{ $row['name'] }}</td><td class="px-4 py-2.5 text-right font-medium">{{ money($row['rate']) }} / {{ $row['unit'] }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endforeach
        </div>
        <p class="mt-4 text-xs text-slate-500">Rates are indicative and vary with market commodity prices, weight and condition. Final payout is confirmed at pickup.</p>
    </div>
</x-layouts.site>
