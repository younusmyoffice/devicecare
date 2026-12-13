<x-layouts.site :title="$area->name . ', ' . $city->name . ' — laptop repair & e-waste pickup'" :description="'Laptop repair by '.repair_service_modes_label().', plus buyback and e-waste pickup in ' . $area->name . ', ' . $city->name . '.'">
    <div class="container-page py-10">
        <nav class="text-xs text-slate-500"><a href="{{ route('locations.city', $city) }}" class="hover:underline">{{ $city->name }}</a> / {{ $area->name }}</nav>
        <h1 class="mt-2 text-3xl font-bold">{{ brand('name') }} in {{ $area->name }}</h1>
        <p class="mt-2 max-w-2xl text-sm text-slate-600">Repair by {{ repair_service_modes_label() }}, plus buyback and e-waste collection in {{ $area->name }}, {{ $city->name }}. Pincodes served: {{ $pincodes->join(', ') }}.</p>

        <div class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($categories as $category)
                <a href="{{ route('repair.category', $category) }}" class="card p-4 text-sm font-medium hover:border-brand-500">{{ $category->name }} repair</a>
            @endforeach
            @if (feature_enabled('buyback'))
                <a href="{{ route('sell.index') }}" class="card p-4 text-sm font-medium hover:border-brand-500">{{ __("Sell your device") }}</a>
            @endif
            @if (feature_enabled('scrap'))
                <a href="{{ route('ewaste.schedule') }}" class="card p-4 text-sm font-medium hover:border-brand-500">{{ __("Scrap pickup") }}</a>
            @endif
        </div>

        <div class="mt-8 flex flex-wrap gap-3">
            <a href="{{ route('repair.book') }}" class="btn-primary">{{ __("Book a repair") }}</a>
            <a href="{{ route('contact') }}" class="btn-outline">{{ __("Contact us") }}</a>
        </div>
    </div>
</x-layouts.site>
