<x-layouts.site :title="feature_enabled('mobile_repair') ? 'Laptop, MacBook & mobile repair' : 'Laptop, MacBook & computer repair'" :description="(feature_enabled('mobile_repair') ? 'Upfront repair pricing for laptops, MacBooks, mobiles and tablets. ' : 'Upfront repair pricing for laptops, MacBooks and desktop computers. ').ucfirst(repair_service_modes_label()).', written warranty.'">
    <section class="bg-brand-900 py-12 text-white">
        <div class="container-page">
            <p class="text-xs font-semibold uppercase tracking-wide text-accent-300">{{ __("Repair services") }}</p>
            <h1 class="mt-2 text-3xl font-extrabold sm:text-4xl">{{ __("Repairs with upfront pricing") }}</h1>
            <p class="mt-3 max-w-2xl text-sm text-white/80">Choose your device, see the starting price for every repair, then book by {{ repair_service_modes_label() }}. No hidden charges — you approve the written quote before work begins.</p>
            <div class="mt-6 flex flex-wrap gap-3">
                <a href="{{ route('repair.book') }}" class="btn-accent">{{ __("Book a repair") }}</a>
                <a href="{{ route('track.form') }}" class="btn border border-white/30 text-white hover:bg-white/10">{{ __("Track repair") }}</a>
            </div>
        </div>
    </section>

    <section class="container-page py-10">
        <h2 class="text-xl font-bold">{{ __("Select your device") }}</h2>
        <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($categories as $category)
                <a href="{{ route('repair.category', $category) }}" class="card flex items-center justify-between p-5 hover:border-brand-500">
                    <div>
                        <p class="font-semibold">{{ $category->name }}</p>
                        <p class="text-xs text-slate-500">{{ $category->models_count }} models supported</p>
                    </div>
                    <span class="text-brand-700">→</span>
                </a>
            @endforeach
        </div>
    </section>

    <section class="bg-slate-50 py-10">
        <div class="container-page">
            <h2 class="text-xl font-bold">{{ __("Popular services") }}</h2>
            <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($services as $service)
                    <div class="card p-4">
                        <p class="text-sm font-semibold">{{ $service->name }}</p>
                        <p class="mt-1 text-xs text-slate-600">{{ $service->description }}</p>
                        <p class="mt-3 text-xs font-semibold text-brand-700">{{ $startingPrice > 0 ? __('From '.money($startingPrice)) : __('Free diagnosis') }}</p>
                    </div>
                @endforeach
            </div>
            <p class="mt-4 text-xs text-slate-500">Starting prices vary by model and part availability. You always see the exact quote for your model before booking.</p>
        </div>
    </section>

    <section class="container-page py-10">
        <h2 class="text-xl font-bold">{{ __("How it works") }}</h2>
        <ol class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([['Book online', 'Pick your device, fault and appointment.'], ['Free diagnosis', 'We confirm the fault and share a written quote.'], ['You approve', 'Work starts only after you approve the price.'], ['Repair & warranty', 'Delivered with a written 30–180 day warranty.']] as $i => [$title, $copy])
                <li class="card p-4">
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-brand-700 text-sm font-bold text-white">{{ $i + 1 }}</span>
                    <p class="mt-3 text-sm font-semibold">{{ $title }}</p>
                    <p class="mt-1 text-xs text-slate-600">{{ $copy }}</p>
                </li>
            @endforeach
        </ol>
    </section>

    @if ($faqs->isNotEmpty())
        <section class="container-page pb-14">
            <h2 class="text-xl font-bold">{{ __("Repair FAQs") }}</h2>
            <div class="mt-4 space-y-2">
                @foreach ($faqs as $faq)
                    <details class="card p-4">
                        <summary class="cursor-pointer text-sm font-semibold">{{ $faq->question }}</summary>
                        <p class="mt-2 text-sm text-slate-600">{{ $faq->answer }}</p>
                    </details>
                @endforeach
            </div>
        </section>
    @endif
</x-layouts.site>
