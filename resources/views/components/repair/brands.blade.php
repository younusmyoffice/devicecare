@props(['brands'])
@if ($brands->isNotEmpty())
<section id="brands" class="section bg-white">
    <div class="container-page">
        <h2 class="section-title">{{ __('Brands we repair') }}</h2>
        <p class="section-sub">{{ __('All major laptop, MacBook and desktop brands, including assembled PCs.') }}</p>
        <div class="mt-8 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
            @foreach ($brands as $item)
                <a href="{{ route('repair.brand', [$item['category'], $item['brand']]) }}" class="card flex h-20 items-center justify-center px-3 text-center text-sm font-bold tracking-tight text-slate-800 transition hover:border-brand-400 hover:text-brand-700 hover:shadow-md sm:text-base">
                    {{ $item['brand']->name }}
                </a>
            @endforeach
        </div>
    </div>
</section>
@endif
