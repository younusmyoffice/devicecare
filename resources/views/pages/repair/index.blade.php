<x-layouts.site :title="feature_enabled('mobile_repair') ? 'Laptop, MacBook & mobile repair' : 'Laptop, MacBook & computer repair in Bengaluru'" :description="(feature_enabled('mobile_repair') ? 'Upfront repair pricing for laptops, MacBooks, mobiles and tablets. ' : 'Laptop, MacBook and desktop repair in Bengaluru with starting prices for every repair. ').'Free diagnosis, written quote and 30-day warranty. '.ucfirst(repair_service_modes_label()).'.'">
    <section class="relative overflow-hidden bg-gradient-to-br from-brand-950 via-brand-800 to-brand-600 text-white">
        <div class="container-page grid gap-8 py-12 lg:grid-cols-2 lg:items-center lg:py-16">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-accent-300">{{ __("Repair services") }}</p>
                <h1 class="mt-2 text-3xl font-extrabold leading-tight sm:text-4xl lg:text-5xl">{{ __('Laptop, MacBook and desktop repair in Bengaluru') }}</h1>
                <p class="mt-4 max-w-2xl text-base text-white/80">{{ __('See the starting price for every repair, then book by shop visit or pickup and drop. You approve the written quote before any paid work begins.') }}</p>
                <div class="mt-6 flex flex-wrap gap-3">
                    <a href="{{ route('repair.book') }}" class="btn-accent">{{ __("Book a repair") }}</a>
                    <a href="{{ route('track.form') }}" class="btn border border-white/30 text-white hover:bg-white/10">{{ __("Track repair") }}</a>
                </div>
                <ul class="mt-8 grid max-w-xl grid-cols-2 gap-3 text-sm">
                    @foreach (['Free diagnosis', 'Written quote first', '30-day warranty', 'Pickup and drop'] as $point)
                        <li class="flex items-center gap-2 rounded-xl bg-white/10 px-3 py-2 font-medium"><span class="text-accent-300" aria-hidden="true">✓</span>{{ __($point) }}</li>
                    @endforeach
                </ul>
            </div>
            <img src="/images/repair/hero.svg" alt="" width="480" height="360" class="mx-auto hidden w-full max-w-md lg:block">
        </div>
    </section>

    <x-repair.devices :categories="$categories" />
    <x-repair.services :groups="$serviceGroups" :heading="__('Popular repairs and starting prices')" />
    <x-repair.brands :brands="$brands" />
    <x-repair.why />
    <x-repair.modes />
    <x-repair.steps />

    @if ($faqs->isNotEmpty())
        <section class="container-page section">
            <h2 class="section-title">{{ __("Repair FAQs") }}</h2>
            <div class="mt-6 space-y-2">
                @foreach ($faqs as $faq)
                    <details class="card p-4">
                        <summary class="cursor-pointer text-sm font-semibold">{{ $faq->question }}</summary>
                        <p class="mt-2 text-sm text-slate-600">{{ $faq->answer }}</p>
                    </details>
                @endforeach
            </div>
        </section>
    @endif

    <x-repair.visit />
</x-layouts.site>
