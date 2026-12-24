<x-layouts.site
    :title="feature_enabled('repairs') ? (feature_enabled('mobile_repair') ? 'Laptop, MacBook and Mobile Repair in Bengaluru' : 'Laptop, MacBook and Desktop Repair in Bengaluru') : null"
    :description="feature_enabled('repairs') ? 'Get a free diagnosis and written quote at our Frazer Town workshop. Book pickup and drop in Bengaluru or visit us for repairs with a 30-day warranty.' : null">
    <section class="relative overflow-hidden bg-gradient-to-br from-brand-950 via-brand-800 to-brand-600 text-white">
        <div class="container-page grid gap-10 py-12 lg:grid-cols-2 lg:items-center lg:py-20">
            <div>
                <p class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold uppercase tracking-wide text-accent-300">
                    {{ __("Laptop, MacBook and desktop repair in Bengaluru") }}
                </p>
                <h1 class="mt-5 text-3xl font-extrabold leading-tight sm:text-4xl lg:text-5xl">
                    {{ __('Laptop repair you can trust,') }} <span class="text-accent-300">{{ feature_enabled('doorstep_repair') ? __("at your doorstep.") : __("at our Bengaluru workshop.") }}</span>
                </h1>
                <p class="mt-4 max-w-xl text-base text-white/80">
                    {{ __('Free diagnosis, a written quote before any work begins and a 30-day warranty on repairs. Visit our shop or book a pickup and drop.') }}
                </p>
                <div class="mt-7 flex flex-wrap gap-3">
                    @if (feature_enabled('repairs'))
                        <a href="{{ route('repair.book') }}" class="btn-accent">{{ __("Book a repair") }}</a>
                        <a href="#services" class="btn bg-white text-brand-900 hover:bg-brand-50">{{ __('See repair prices') }}</a>
                    @endif
                    @if (feature_enabled('amc'))
                        <a href="{{ route('business') }}" class="btn border border-white/30 text-white hover:bg-white/10">{{ __("Business & AMC") }}</a>
                    @endif
                    @if (feature_enabled('buyback'))
                        <a href="{{ route('sell.index') }}" class="btn border border-white/30 text-white hover:bg-white/10">{{ __("Get buyback price") }}</a>
                    @endif
                    @if (feature_enabled('shop'))
                        <a href="{{ route('laptops.index') }}" class="btn border border-white/30 text-white hover:bg-white/10">{{ __("Buy a laptop") }}</a>
                    @endif
                </div>
                <ul class="mt-8 grid max-w-xl grid-cols-2 gap-3 text-sm">
                    @foreach (['Free diagnosis', 'Written quote first', '30-day warranty', 'Pickup and drop'] as $point)
                        <li class="flex items-center gap-2 rounded-xl bg-white/10 px-3 py-2 font-medium"><span class="text-accent-300" aria-hidden="true">✓</span>{{ __($point) }}</li>
                    @endforeach
                </ul>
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
                @else
                    <img src="/images/repair/hero.svg" alt="" width="480" height="360" class="mx-auto w-full max-w-md lg:max-w-lg">
                @endif
            </div>
        </div>
        @if (feature_enabled('repairs') && $categories->isNotEmpty())
            <div class="border-t border-white/10 bg-brand-950/40">
                <div class="container-page flex flex-wrap items-center gap-3 py-4 text-sm">
                    <span class="font-semibold text-white/80">{{ __('What needs repair?') }}</span>
                    @foreach ($categories as $category)
                        <a href="{{ route('repair.category', $category) }}" class="rounded-full bg-white px-4 py-1.5 font-semibold text-brand-800 hover:bg-brand-50">{{ $category->name }}</a>
                    @endforeach
                </div>
            </div>
        @endif
    </section>

    @php
        $others = [];
        if (feature_enabled('amc')) {
            $others[] = ['AMC for business', 'Preventive maintenance and priority support for your office devices.', route('business'), 'M4 7h16v13H4zM8 7V4h8v3'];
        }
        if (feature_enabled('shop')) {
            $others[] = ['Buy refurbished', 'Grade-A refurbished laptops with 6-month warranty and invoice.', route('laptops.index'), 'M3 6h18v10H3zM2 20h20'];
        }
        if (feature_enabled('buyback')) {
            $others[] = ['Sell your device', 'Instant online quote, free doorstep pickup and same-day payout.', route('sell.index'), 'M12 3v12m0 0 4-4m-4 4-4-4M4 19h16'];
        }
        if (feature_enabled('scrap')) {
            $others[] = ['Recycle e-waste', 'Certified recycling with data destruction and a compliance certificate.', route('ewaste.index'), 'M4 7h16M9 7V5h6v2M6 7l1 13h10l1-13'];
        }
    @endphp
    @if ($others !== [])
        <section class="container-page py-12">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($others as [$title, $copy, $link, $path])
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
        <x-repair.services :groups="$serviceGroups" />
        <x-repair.devices :categories="$categories" />
        <x-repair.brands :brands="$brands" />
        <x-repair.why />
        <x-repair.modes />
        <x-repair.steps />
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
            <h2 class="text-2xl font-bold">{{ __('What our customers say') }}</h2>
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

    @if (feature_enabled('repairs'))
        <x-repair.visit />
    @endif

    <section class="container-page pb-16">
        <div class="rounded-3xl bg-brand-50 px-6 py-10 text-center">
            <h2 class="text-2xl font-bold">{{ __("Need a hand deciding?") }}</h2>
            <p class="mx-auto mt-2 max-w-xl text-sm text-slate-700">{{ feature_enabled('buyback') || feature_enabled('scrap') ? __("Tell us the device and the problem. We'll suggest the most economical option.") : __("Tell us the device and the problem and our team will recommend the right repair.") }}</p>
            <div class="mt-5 flex flex-wrap justify-center gap-3">
                <a href="{{ route('contact') }}" class="btn-primary">{{ __("Talk to us") }}</a>
                <a href="{{ route('track.form') }}" class="btn-outline">{{ __("Track a booking") }}</a>
            </div>
        </div>
    </section>
</x-layouts.site>
