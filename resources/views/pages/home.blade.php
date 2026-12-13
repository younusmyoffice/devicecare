<x-layouts.site>
    <section class="relative overflow-hidden bg-gradient-to-br from-brand-900 via-brand-800 to-brand-700 text-white">
        <div class="container-page grid gap-10 py-14 lg:grid-cols-2 lg:items-center lg:py-20">
            <div>
                <p class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold uppercase tracking-wide text-accent-300">
                    {{ __("Laptop, MacBook and desktop repair in Bengaluru") }}
                </p>
                <h1 class="mt-5 text-3xl font-extrabold leading-tight sm:text-4xl lg:text-5xl">
                    Expert laptop repair and maintenance — <span class="text-accent-400">{{ feature_enabled('doorstep_repair') ? __("at your doorstep.") : __("at our Bengaluru workshop.") }}</span>
                </h1>
                <p class="mt-4 max-w-xl text-base text-white/80">
                    Upfront starting prices, a written quote before work begins and a written warranty. Book by {{ repair_service_modes_label() }}.
                </p>
                <div class="mt-7 flex flex-wrap gap-3">
                    @if (feature_enabled('repairs'))
                        <a href="{{ route('repair.index') }}" class="btn-accent">{{ __("Book a repair") }}</a>
                    @endif
                    @if (feature_enabled('amc'))
                        <a href="{{ route('business') }}" class="btn bg-white text-brand-900 hover:bg-slate-100">{{ __("Business & AMC") }}</a>
                    @endif
                    @if (feature_enabled('buyback'))
                        <a href="{{ route('sell.index') }}" class="btn border border-white/30 text-white hover:bg-white/10">{{ __("Get buyback price") }}</a>
                    @endif
                    @if (feature_enabled('shop'))
                        <a href="{{ route('laptops.index') }}" class="btn border border-white/30 text-white hover:bg-white/10">{{ __("Buy a laptop") }}</a>
                    @endif
                </div>
                <dl class="mt-8 grid grid-cols-2 gap-4 sm:grid-cols-4">
                    @foreach ([['customers', 'Happy customers'], ['repairs', 'Devices repaired'], ['rating', 'Average rating'], ['cities', 'Cities served']] as [$key, $label])
                        <div>
                            <dt class="text-xl font-bold text-accent-300">{{ $stats[$key] }}</dt>
                            <dd class="text-[11px] uppercase tracking-wide text-white/60">{{ $label }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>
            <div class="relative">
                @if (feature_enabled('scrap') && $rates->isNotEmpty())
                    <div class="rounded-3xl bg-white/15 p-6">
                        <p class="text-sm font-semibold text-accent-300">{{ __("Today's scrap rates") }}</p>
                        <ul class="mt-3 divide-y divide-white/10">
                            @foreach ($rates as $rate)
                                <li class="flex items-center justify-between py-2 text-sm">
                                    <span class="text-white/85">{{ $rate['name'] }}</span>
                                    <span class="font-semibold">{{ money($rate['rate']) }} <span class="text-xs font-normal text-white/90">/{{ $rate['unit'] }}</span></span>
                                </li>
                            @endforeach
                        </ul>
                        <a href="{{ route('scrap.rates') }}" class="mt-4 inline-flex text-xs font-semibold text-accent-300 hover:underline">{{ __("See full rate card →") }}</a>
                    </div>
                @elseif (feature_enabled('repairs'))
                    <div class="rounded-3xl bg-white/15 p-6">
                        <p class="text-sm font-semibold text-accent-300">{{ __("Why book with us") }}</p>
                        <ul class="mt-3 space-y-3 text-sm text-white/85">
                            <li>{{ __("Quote approved by you before any work begins.") }}</li>
                            <li>{{ __("Written warranty on parts and workmanship.") }}</li>
                            <li>{{ ucfirst(repair_service_modes_label()) }}.</li>
                            <li>{{ __("Free diagnosis before you commit to a repair.") }}</li>
                        </ul>
                        <a href="{{ route('repair.index') }}" class="mt-4 inline-flex text-xs font-semibold text-accent-300 hover:underline">{{ __("See repair services →") }}</a>
                    </div>
                @endif
            </div>
        </div>
    </section>

    @php
        $services = [];
        if (feature_enabled('repairs')) {
            $services[] = ['Repair', 'Screen, battery, keyboard, motherboard and data recovery with a written quote and warranty.', route('repair.index'), 'M12 3v18M5 8h14M5 16h14'];
        }
        if (feature_enabled('amc')) {
            $services[] = ['AMC for business', 'Preventive maintenance and priority support for your office devices.', route('business'), 'M4 7h16v13H4zM8 7V4h8v3'];
        }
        if (feature_enabled('shop')) {
            $services[] = ['Buy refurbished', 'Grade-A refurbished laptops with 6-month warranty and invoice.', route('laptops.index'), 'M3 6h18v10H3zM2 20h20'];
        }
        if (feature_enabled('buyback')) {
            $services[] = ['Sell your device', 'Instant online quote, free doorstep pickup and same-day payout.', route('sell.index'), 'M12 3v12m0 0 4-4m-4 4-4-4M4 19h16'];
        }
        if (feature_enabled('scrap')) {
            $services[] = ['Recycle e-waste', 'Certified recycling with data destruction and a compliance certificate.', route('ewaste.index'), 'M4 7h16M9 7V5h6v2M6 7l1 13h10l1-13'];
        }
    @endphp
    @if ($services !== [])
        <section class="container-page py-12">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($services as [$title, $copy, $link, $path])
                    <a href="{{ $link }}" class="card group p-5 transition hover:-translate-y-0.5 hover:shadow-lg">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5"><path d="{{ $path }}"/></svg>
                        </span>
                        <h2 class="mt-3 text-base font-semibold group-hover:text-brand-700">{{ $title }}</h2>
                        <p class="mt-1 text-sm text-slate-600">{{ $copy }}</p>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    @if (feature_enabled('repairs'))
    <section class="bg-slate-50 py-12">
        <div class="container-page">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="text-2xl font-bold">{{ __("Repair what you own") }}</h2>
                    <p class="mt-1 text-sm text-slate-600">{{ __("Pick your device — transparent pricing for every model.") }}</p>
                </div>
                <a href="{{ route('repair.index') }}" class="btn-outline btn-sm">{{ __("All services") }}</a>
            </div>
            <div class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                @foreach ($categories as $category)
                    <a href="{{ route('repair.category', $category) }}" class="card px-4 py-6 text-center text-sm font-semibold hover:border-brand-600 hover:text-brand-700">
                        {{ $category->name }}
                        <span class="mt-1 block text-[11px] font-normal text-slate-500">{{ $category->models_count }} models</span>
                    </a>
                @endforeach
            </div>
            <div class="mt-4 flex flex-wrap gap-2">
                @foreach ($brands as $brand)
                    <a href="{{ route('repair.index') }}" class="rounded-full border border-slate-200 bg-white px-3 py-1 text-xs font-medium text-slate-600 hover:border-brand-600 hover:text-brand-700">{{ $brand->name }}</a>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    @if ($featured->isNotEmpty())
        <section class="container-page py-12">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="text-2xl font-bold">{{ __("Refurbished laptops, ready to ship") }}</h2>
                    <p class="mt-1 text-sm text-slate-600">{{ __("Tested on 40+ checkpoints. 6-month warranty. Free delivery.") }}</p>
                </div>
                <a href="{{ route('laptops.index') }}" class="btn-outline btn-sm">{{ __("Shop all") }}</a>
            </div>
            <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($featured as $product)
                    <x-product-card :product="$product" />
                @endforeach
            </div>
        </section>
    @endif

    @if ($amcPlans->isNotEmpty())
        <section class="bg-brand-900 py-12 text-white">
            <div class="container-page grid gap-8 lg:grid-cols-2 lg:items-center">
                <div>
                    <h2 class="text-2xl font-bold">{{ __("Maintenance contracts for your team") }}</h2>
                    <p class="mt-2 text-sm text-white/75">Keep office laptops and desktops healthy with scheduled preventive visits, priority repairs and one predictable annual price.</p>
                    <ul class="mt-4 space-y-2 text-sm text-white/85">
                        <li>{{ __("Scheduled preventive maintenance visits") }}</li>
                        <li>{{ __("Priority repair support for covered devices") }}</li>
                        <li>{{ __("One annual contract, no surprise invoices") }}</li>
                    </ul>
                    <a href="{{ route('business') }}" class="btn-accent mt-6">{{ __("Explore AMC plans") }}</a>
                </div>
                <div class="grid gap-3">
                    @foreach ($amcPlans as $plan)
                        <a href="{{ route('business.amc', $plan->slug) }}" class="rounded-2xl bg-white/10 p-4 hover:bg-white/15">
                            <p class="font-semibold">{{ $plan->name }}</p>
                            <p class="mt-1 text-sm text-white/75">{{ money($plan->price_per_device) }} per device · {{ $plan->duration_months }} months</p>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($testimonials->isNotEmpty())
        <section class="container-page py-12">
            <h2 class="text-2xl font-bold">Loved by {{ $stats['customers'] }} customers</h2>
            <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($testimonials as $testimonial)
                    <figure class="card p-5">
                        <div class="flex text-accent-500" role="img" aria-label="{{ $testimonial->rating }} out of 5">
                            @for ($i = 1; $i <= 5; $i++)
                                <svg viewBox="0 0 20 20" fill="currentColor" class="h-4 w-4 {{ $i <= $testimonial->rating ? '' : 'text-slate-200' }}"><path d="M10 1.5l2.6 5.3 5.9.9-4.3 4.1 1 5.8-5.2-2.7-5.2 2.7 1-5.8L1.5 7.7l5.9-.9z"/></svg>
                            @endfor
                        </div>
                        <blockquote class="mt-3 text-sm text-slate-700">“{{ $testimonial->comment }}”</blockquote>
                        <figcaption class="mt-3 text-xs text-slate-500">{{ $testimonial->name }} · {{ $testimonial->city }}</figcaption>
                    </figure>
                @endforeach
            </div>
        </section>
    @endif

    @if ($posts->isNotEmpty())
        <section class="bg-slate-50 py-12">
            <div class="container-page">
                <div class="flex items-end justify-between">
                    <h2 class="text-2xl font-bold">{{ __("From the blog") }}</h2>
                    <a href="{{ route('blog.index') }}" class="text-sm font-semibold text-brand-700 hover:underline">{{ __("All articles") }}</a>
                </div>
                <div class="mt-6 grid gap-4 sm:grid-cols-3">
                    @foreach ($posts as $post)
                        <a href="{{ route('blog.show', $post) }}" class="card p-5 hover:border-brand-400">
                            <p class="text-xs font-semibold uppercase tracking-wide text-brand-700">{{ $post->category?->name ?? 'Guides' }}</p>
                            <h3 class="mt-2 text-base font-semibold">{{ $post->title }}</h3>
                            <p class="mt-2 line-clamp-2 text-sm text-slate-600">{{ $post->excerpt }}</p>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($faqs->isNotEmpty())
        <section class="container-page py-12">
            <h2 class="text-2xl font-bold">{{ __("Questions, answered") }}</h2>
            <div class="mt-5 space-y-2">
                @foreach ($faqs as $faq)
                    <details class="card p-4">
                        <summary class="cursor-pointer text-sm font-semibold">{{ $faq->question }}</summary>
                        <p class="mt-2 text-sm text-slate-600">{{ $faq->answer }}</p>
                    </details>
                @endforeach
            </div>
            <a href="{{ route('faq') }}" class="mt-4 inline-flex text-sm font-semibold text-brand-700 hover:underline">{{ __("All FAQs →") }}</a>
        </section>
    @endif

    <section class="container-page pb-12">
        <x-pwa-install-section />
    </section>

    <section class="container-page pb-16">
        <div class="rounded-3xl bg-accent-50 px-6 py-10 text-center">
            <h2 class="text-2xl font-bold">{{ __("Need a hand deciding?") }}</h2>
            <p class="mx-auto mt-2 max-w-xl text-sm text-slate-700">{{ feature_enabled('buyback') || feature_enabled('scrap') ? __("Tell us the device and the problem. We'll suggest the most economical option.") : __("Tell us the device and the problem and our team will recommend the right repair.") }}</p>
            <div class="mt-5 flex flex-wrap justify-center gap-3">
                <a href="{{ route('contact') }}" class="btn-primary">{{ __("Talk to us") }}</a>
                <a href="{{ route('track.form') }}" class="btn-outline">{{ __("Track a booking") }}</a>
            </div>
        </div>
    </section>
</x-layouts.site>
