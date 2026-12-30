@php
    $summary = match ($category->slug) {
        'laptop' => __('Compare prices for laptop screen replacement, keyboard repair and battery replacement in Bengaluru.'),
        'macbook' => __('Compare prices for MacBook battery replacement, display replacement and logic board repair in Bengaluru.'),
        'desktop' => __('Compare prices for desktop motherboard repair, SSD upgrades and all-in-one screen replacement in Bengaluru.'),
        default => null,
    };
@endphp
<x-layouts.site :title="$category->name.' Repair in Bengaluru'" :description="$summary ?? 'Find '.$category->name.' repair services and starting prices by brand and model. Visit our workshop or book pickup and drop in Bengaluru.'">
    <div class="container-page py-8">
        <nav class="text-xs text-slate-500"><a href="{{ route('home') }}" class="hover:underline">{{ __("Home") }}</a> / <a href="{{ route('repair.index') }}" class="hover:underline">{{ __("Repair") }}</a> / <span>{{ $category->name }}</span></nav>
        <h1 class="mt-2 text-3xl font-bold">{{ $category->name }} repair</h1>
        <p class="mt-2 max-w-2xl text-sm text-slate-600">
            @if ($summary)
                {{ $summary }} {{ __('Select your brand for model-specific prices and a free diagnosis.') }}
            @else
                Select your brand to see model-wise starting prices. Every repair includes diagnosis, a written quote and a written warranty.
            @endif
        </p>

        <div class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($brands as $brand)
                <a href="{{ route('repair.brand', [$category, $brand]) }}" class="card px-4 py-5 text-sm font-semibold hover:border-brand-500 hover:text-brand-700">{{ $brand->name }}</a>
            @endforeach
        </div>

        @if ($services->isNotEmpty())
            <h2 class="mt-10 text-xl font-bold">{{ __("Services offered") }}</h2>
            <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($services as $service)
                    <a href="{{ route('repair.book') }}" class="card flex gap-4 p-4 transition hover:border-brand-400 hover:shadow-md">
                        <img src="{{ $service->imageUrl() }}" alt="" width="96" height="72" loading="lazy" class="h-[72px] w-24 shrink-0 rounded-xl">
                        <div>
                            <p class="text-sm font-semibold text-slate-900">{{ $service->name }}</p>
                            <p class="mt-1 text-xs text-slate-600">{{ $service->description }}</p>
                            @if ((int) $service->base_price > 0)
                                <p class="mt-2 text-xs text-slate-500">{{ __('Starting from') }} <span class="font-bold text-brand-700">{{ money($service->base_price) }}</span></p>
                            @else
                                <p class="mt-2 text-xs font-bold text-brand-700">{{ __('Free') }}</p>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>
        @endif

        @if ($popularModels->isNotEmpty())
            <h2 class="mt-10 text-xl font-bold">{{ __("Popular models") }}</h2>
            <div class="mt-4 flex flex-wrap gap-2">
                @foreach ($popularModels as $model)
                    <a href="{{ route('repair.model', [$category, $model->brand, $model]) }}" class="rounded-full border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-700 hover:border-brand-500 hover:text-brand-700">{{ $model->brand?->name }} {{ $model->name }}</a>
                @endforeach
            </div>
        @endif
    </div>
</x-layouts.site>
