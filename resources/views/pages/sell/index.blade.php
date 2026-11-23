<x-layouts.site title="Sell your laptop, MacBook, phone or tablet" description="Instant online buyback estimate, free doorstep pickup and same-day payment across 6 cities.">
    <section class="bg-brand-900 py-12 text-white">
        <div class="container-page grid gap-8 lg:grid-cols-2 lg:items-center">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-accent-300">{{ __("Buyback") }}</p>
                <h1 class="mt-2 text-3xl font-extrabold sm:text-4xl">{{ __("Sell your device in 3 minutes") }}</h1>
                <p class="mt-3 text-sm text-white/80">Answer a few condition questions, get an instant estimate, and we'll pick the device up for free. Payment lands in your UPI or bank account before the agent leaves.</p>
                <div class="mt-6 flex flex-wrap gap-3">
                    <a href="{{ route('sell.quote') }}" class="btn-accent">{{ __("Get instant estimate") }}</a>
                    <a href="{{ route('scrap.rates') }}" class="btn border border-white/30 text-white hover:bg-white/10">{{ __("See scrap rates") }}</a>
                </div>
                <ul class="mt-6 grid gap-2 text-xs text-white/70 sm:grid-cols-3">
                    <li>{{ __("\u2713 Free doorstep pickup") }}</li>
                    <li>{{ __("\u2713 Instant UPI payout") }}</li>
                    <li>{{ __("\u2713 Data wiped securely") }}</li>
                </ul>
            </div>
            <div class="rounded-2xl bg-white/10 p-5">
                <p class="text-sm font-semibold">{{ __("What can you sell?") }}</p>
                <div class="mt-3 grid grid-cols-2 gap-2 text-sm">
                    @foreach ($categories as $category)
                        <a href="{{ route('sell.quote') }}" class="rounded-xl bg-white/5 px-3 py-2 hover:bg-white/10">{{ $category->name }} <span class="text-[10px] text-white/50">{{ $category->models_count }} models</span></a>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    <section class="container-page py-10">
        <h2 class="text-xl font-bold">{{ __("How buyback works") }}</h2>
        <ol class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([['Answer questions', 'Select your model and condition — takes under 3 minutes.'], ['Get an estimate', 'See the price range instantly, with the deductions explained.'], ['Free pickup', 'An agent inspects the device at your doorstep.'], ['Get paid', 'Accept the final offer and receive payment on the spot.']] as $i => [$title, $copy])
                <li class="card p-4">
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-brand-700 text-sm font-bold text-white">{{ $i + 1 }}</span>
                    <p class="mt-3 text-sm font-semibold">{{ $title }}</p>
                    <p class="mt-1 text-xs text-slate-600">{{ $copy }}</p>
                </li>
            @endforeach
        </ol>
    </section>

    <section class="bg-slate-50 py-10">
        <div class="container-page grid gap-6 lg:grid-cols-2">
            <div class="card-pad">
                <h2 class="text-lg font-bold">{{ __("Why sell to DeviceCare?") }}</h2>
                <ul class="mt-3 space-y-2 text-sm text-slate-700">
                    <li>{{ __("\u2713 Higher payout than typical exchange offers \u2014 we refurbish and resell directly.") }}</li>
                    <li>{{ __("\u2713 Transparent deductions, no last-minute haggling at the door.") }}</li>
                    <li>{{ __("\u2713 Free pickup in Bengaluru, Hyderabad, Chennai, Pune, Mumbai and Delhi NCR.") }}</li>
                    <li>{{ __("\u2713 Secure data wipe with an optional data-destruction certificate.") }}</li>
                </ul>
            </div>
            <div class="card-pad">
                <h2 class="text-lg font-bold">{{ __("Prefer to recycle?") }}</h2>
                <p class="mt-2 text-sm text-slate-600">Devices that are too old or damaged for buyback can be recycled. We pay scrap value by weight and issue a recycling certificate for businesses.</p>
                <a href="{{ route('ewaste.index') }}" class="btn-outline mt-4">{{ __("E-waste recycling") }}</a>
            </div>
        </div>
    </section>

    @if ($faqs->isNotEmpty())
        <section class="container-page py-10">
            <h2 class="text-xl font-bold">{{ __("Buyback FAQs") }}</h2>
            <div class="mt-4 space-y-2">
                @foreach ($faqs as $faq)
                    <details class="card p-4"><summary class="cursor-pointer text-sm font-semibold">{{ $faq->question }}</summary><p class="mt-2 text-sm text-slate-600">{{ $faq->answer }}</p></details>
                @endforeach
            </div>
        </section>
    @endif
</x-layouts.site>
