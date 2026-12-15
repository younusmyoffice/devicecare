@props(['groups', 'heading' => null])
@if ($groups->isNotEmpty())
<section id="services" class="section bg-white">
    <div class="container-page">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-brand-600">{{ __('Repair services') }}</p>
                <h2 class="section-title mt-1">{{ $heading ?? __('What we repair') }}</h2>
                <p class="section-sub">{{ __('Starting prices are shown for each repair. The final price is set by a written quote after a free diagnosis.') }}</p>
            </div>
            <a href="{{ route('repair.book') }}" class="btn-primary btn-sm">{{ __('Book a repair') }}</a>
        </div>
        <div class="mt-8 grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3 lg:grid-cols-4">
            @foreach ($groups as $group)
                <a href="{{ route('repair.book') }}" class="card group flex flex-col overflow-hidden transition hover:-translate-y-0.5 hover:border-brand-400 hover:shadow-lg">
                    <img src="{{ $group['image'] }}" alt="" width="160" height="120" loading="lazy" class="aspect-[4/3] w-full bg-brand-50 object-cover">
                    <div class="flex flex-1 flex-col p-3 sm:p-4">
                        <h3 class="text-sm font-semibold text-slate-900 group-hover:text-brand-700 sm:text-base">{{ __($group['title']) }}</h3>
                        <p class="mt-1 hidden text-xs text-slate-600 sm:block">{{ __($group['copy']) }}</p>
                        <p class="mt-auto pt-3 text-xs text-slate-500">{{ __('Starting from') }} <span class="text-sm font-bold text-brand-700">{{ money($group['from']) }}</span></p>
                    </div>
                </a>
            @endforeach
        </div>
    </div>
</section>
@endif
