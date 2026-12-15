@props(['categories'])
@if ($categories->isNotEmpty())
<section id="devices" class="section bg-brand-50/60">
    <div class="container-page">
        <h2 class="section-title">{{ __('Select your device') }}</h2>
        <p class="section-sub">{{ __('Choose your device to see the repairs and starting prices for your model.') }}</p>
        <div class="mt-8 grid gap-4 sm:grid-cols-3">
            @foreach ($categories as $category)
                <a href="{{ route('repair.category', $category) }}" class="card group flex items-center gap-4 p-4 transition hover:border-brand-400 hover:shadow-lg">
                    <img src="/images/repair/device-{{ in_array($category->slug, ['laptop', 'macbook', 'desktop'], true) ? $category->slug : 'laptop' }}.svg" alt="" width="96" height="72" loading="lazy" class="h-[72px] w-24 shrink-0 rounded-xl">
                    <div>
                        <p class="font-semibold text-slate-900 group-hover:text-brand-700">{{ $category->name }}</p>
                        <p class="text-xs text-slate-500">{{ $category->models_count }} {{ __('models supported') }}</p>
                        <p class="mt-1 text-xs font-semibold text-brand-700">{{ __('See repairs') }} →</p>
                    </div>
                </a>
            @endforeach
        </div>
    </div>
</section>
@endif
