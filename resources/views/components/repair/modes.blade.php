<section id="how-to-repair" class="section bg-white">
    <div class="container-page">
        <h2 class="section-title">{{ __('Choose how you repair') }}</h2>
        <p class="section-sub">{{ __('Bring your device to our shop or let our staff collect it. Diagnosis is free either way.') }}</p>
        <div class="mt-8 grid gap-4 lg:grid-cols-2">
            <div class="card relative overflow-hidden p-6 ring-2 ring-brand-600">
                <span class="badge absolute right-4 top-4 bg-brand-600 text-white">{{ __('Most convenient') }}</span>
                <h3 class="text-lg font-bold text-slate-900">{{ __('Pickup and drop') }}</h3>
                <ul class="mt-4 space-y-2 text-sm text-slate-700">
                    @foreach (['Our staff collect your device from your home or office.', 'Device condition and accessories recorded with photos at pickup.', 'Any pickup charge is shown before you confirm the booking.', 'Returned to you after repair, released only with your handover code.'] as $line)
                        <li class="flex gap-2"><span class="mt-0.5 text-brand-600" aria-hidden="true">✓</span>{{ __($line) }}</li>
                    @endforeach
                </ul>
                <a href="{{ route('repair.book') }}" class="btn-primary mt-6">{{ __('Book a pickup') }}</a>
            </div>
            <div class="card p-6">
                <h3 class="text-lg font-bold text-slate-900">{{ __('Visit our shop') }}</h3>
                <ul class="mt-4 space-y-2 text-sm text-slate-700">
                    <li class="flex gap-2"><span class="mt-0.5 text-brand-600" aria-hidden="true">✓</span>{{ brand('address') }}</li>
                    <li class="flex gap-2"><span class="mt-0.5 text-brand-600" aria-hidden="true">✓</span>{{ brand('hours') }}</li>
                    @foreach (['Free diagnosis before you decide on a repair.', 'Talk to the technician about the fault and the options.'] as $line)
                        <li class="flex gap-2"><span class="mt-0.5 text-brand-600" aria-hidden="true">✓</span>{{ __($line) }}</li>
                    @endforeach
                </ul>
                <div class="mt-6 flex flex-wrap gap-3">
                    <a href="{{ route('repair.book') }}" class="btn-outline">{{ __('Book a shop visit') }}</a>
                    <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode(brand('address')) }}" target="_blank" rel="noopener" class="btn-ghost">{{ __('Get directions') }} ↗</a>
                </div>
            </div>
        </div>
    </div>
</section>
