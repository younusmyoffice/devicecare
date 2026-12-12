@php
    $fullService = feature_enabled('shop') || feature_enabled('buyback') || feature_enabled('scrap');
@endphp
<x-layouts.site :title="'About '.brand('name')" :description="brand('name').' repairs '.(feature_enabled('mobile_repair') ? 'laptops, MacBooks, phones and tablets' : 'laptops, MacBooks and desktop computers').' with upfront pricing and a written warranty.'">
    <section class="bg-brand-900 py-12 text-white">
        <div class="container-page">
            <p class="text-xs font-semibold uppercase tracking-wide text-accent-300">{{ __("About us") }}</p>
            <h1 class="mt-2 text-3xl font-extrabold sm:text-4xl">{{ $fullService ? __("Repair. Reuse. Recycle.") : __("Honest repairs, explained upfront.") }}</h1>
            <p class="mt-3 max-w-2xl text-sm text-white/80">{{ brand('name') }} is based in Bengaluru. We believe devices should be repaired and kept in use before they're replaced.</p>
        </div>
    </section>
    <div class="container-page grid gap-6 py-10 lg:grid-cols-3">
        <div class="lg:col-span-2 space-y-6">
            <div class="card-pad">
                <h2 class="text-lg font-bold">{{ __("What we do") }}</h2>
                <p class="mt-2 text-sm text-slate-700">We diagnose and repair {{ repair_devices_label() }} faults: screens, keyboards, batteries, charging, motherboards, software and data issues.@if (feature_enabled('amc')) We also offer annual maintenance contracts for homes and businesses.@endif</p>
                @if ($fullService)
                    <p class="mt-2 text-sm text-slate-700">@if (feature_enabled('shop'))We sell refurbished laptops with a warranty. @endif @if (feature_enabled('buyback'))We buy back used devices. @endif @if (feature_enabled('scrap'))We recycle e-waste through authorised partners. @endif</p>
                @endif
            </div>
            <div class="card-pad">
                <h2 class="text-lg font-bold">{{ __("How we work") }}</h2>
                <ul class="mt-3 space-y-2 text-sm text-slate-700">
                    <li>{{ __("· Upfront pricing — you approve the quote before any work begins.") }}</li>
                    <li>{{ __("· Certified technicians, genuine parts, written warranty.") }}</li>
                    @if (feature_enabled('shop'))
                        <li>{{ __("· Honest grading on refurbished devices — no surprises.") }}</li>
                    @endif
                    @if (feature_enabled('buyback') || feature_enabled('scrap'))
                        <li>{{ __("· Data wiped to NIST 800-88 aligned standards, with certificates.") }}</li>
                    @endif
                </ul>
            </div>
        </div>
        <aside class="space-y-4">
            <div class="card-pad">
                <h2 class="text-sm font-bold uppercase tracking-wide text-slate-500">{{ __("Visit or call") }}</h2>
                @if (brand('address'))
                    <p class="mt-2 text-sm text-slate-700">{{ brand('address') }}</p>
                @endif
                @if (brand('phone'))
                    <p class="mt-2 text-sm"><a class="font-semibold text-brand-800 hover:underline" href="tel:{{ preg_replace('/[^0-9+]/', '', brand('phone')) }}">{{ brand('phone') }}</a></p>
                @endif
                @if (brand('email'))
                    <p class="mt-1 text-sm"><a class="text-brand-800 hover:underline" href="mailto:{{ brand('email') }}">{{ brand('email') }}</a></p>
                @endif
            </div>
        </aside>
    </div>
    @if ($testimonials->isNotEmpty())
        <div class="container-page pb-12">
            <h2 class="text-xl font-bold">{{ __("What customers say") }}</h2>
            <div class="mt-4 grid gap-3 sm:grid-cols-3">
                @foreach ($testimonials as $testimonial)
                    <blockquote class="card p-4 text-sm text-slate-700">“{{ $testimonial->comment }}”<footer class="mt-2 text-xs text-slate-500">— {{ $testimonial->name }}</footer></blockquote>
                @endforeach
            </div>
        </div>
    @endif
</x-layouts.site>
