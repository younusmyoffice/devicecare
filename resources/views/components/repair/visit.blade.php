<section id="visit" class="section bg-white">
    <div class="container-page grid gap-6 lg:grid-cols-2 lg:items-center">
        <div>
            <h2 class="section-title">{{ __('Visit our computer repair shop in Bengaluru') }}</h2>
            <p class="section-sub">{{ __('Walk in for a free diagnosis or call us to book a pickup.') }}</p>
            <dl class="mt-6 space-y-4 text-sm">
                <div><dt class="font-semibold text-slate-900">{{ __('Address') }}</dt><dd class="mt-1 text-slate-600">{{ brand('address') }}</dd></div>
                <div><dt class="font-semibold text-slate-900">{{ __('Opening hours') }}</dt><dd class="mt-1 text-slate-600">{{ brand('hours') }}</dd></div>
                <div><dt class="font-semibold text-slate-900">{{ __('Phone') }}</dt><dd class="mt-1"><a href="tel:{{ brand('phone') }}" class="link">{{ brand('phone') }}</a></dd></div>
                <div><dt class="font-semibold text-slate-900">{{ __('Email') }}</dt><dd class="mt-1"><a href="mailto:{{ brand('email') }}" class="link">{{ brand('email') }}</a></dd></div>
            </dl>
        </div>
        <div class="rounded-3xl bg-gradient-to-br from-brand-700 to-brand-900 p-8 text-white">
            <p class="text-sm font-semibold text-accent-300">{{ __('Ready when you are') }}</p>
            <p class="mt-2 text-2xl font-bold">{{ __('Book your repair in under two minutes.') }}</p>
            <div class="mt-6 flex flex-wrap gap-3">
                <a href="{{ route('repair.book') }}" class="btn-accent">{{ __('Book a repair') }}</a>
                <a href="tel:{{ brand('phone') }}" class="btn border border-white/30 text-white hover:bg-white/10">{{ __('Call us') }}</a>
                <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode(brand('address')) }}" target="_blank" rel="noopener" class="btn border border-white/30 text-white hover:bg-white/10">{{ __('Get directions') }} ↗</a>
            </div>
        </div>
    </div>
</section>
