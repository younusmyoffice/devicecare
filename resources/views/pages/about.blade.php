<x-layouts.site title="About DeviceCare" description="DeviceCare repairs, refurbishes and responsibly recycles laptops and electronics across India.">
    <section class="bg-brand-900 py-12 text-white">
        <div class="container-page">
            <p class="text-xs font-semibold uppercase tracking-wide text-accent-300">{{ __("About us") }}</p>
            <h1 class="mt-2 text-3xl font-extrabold sm:text-4xl">{{ __("Repair. Reuse. Recycle.") }}</h1>
            <p class="mt-3 max-w-2xl text-sm text-white/80">We started DeviceCare in Bengaluru with one belief: devices should be repaired and reused before they're replaced. Today we repair, refurbish, buy back and recycle electronics across six cities.</p>
        </div>
    </section>
    <div class="container-page grid gap-6 py-10 lg:grid-cols-3">
        <div class="lg:col-span-2 space-y-6">
            <div class="card-pad">
                <h2 class="text-lg font-bold">{{ __("What we do") }}</h2>
                <p class="mt-2 text-sm text-slate-700">DeviceCare runs four connected businesses: a doorstep repair service for laptops, MacBooks, phones and tablets; a refurbished laptop shop; an instant buyback programme for used devices; and an e-waste recycling service with certified data destruction.</p>
                <p class="mt-2 text-sm text-slate-700">Every device that comes to us is diagnosed, repaired where economical, and either resold with a warranty or dismantled through certified recycling partners. Nothing goes to landfill.</p>
            </div>
            <div class="card-pad">
                <h2 class="text-lg font-bold">{{ __("How we work") }}</h2>
                <ul class="mt-3 space-y-2 text-sm text-slate-700">
                    <li>{{ __("\u00b7 Upfront pricing \u2014 you approve the quote before any work begins.") }}</li>
                    <li>{{ __("\u00b7 Certified technicians, genuine parts, written warranty.") }}</li>
                    <li>{{ __("\u00b7 Honest grading on refurbished devices \u2014 no surprises.") }}</li>
                    <li>{{ __("\u00b7 Data wiped to NIST 800-88 aligned standards, with certificates.") }}</li>
                </ul>
            </div>
        </div>
        <aside class="space-y-4">
            <div class="card-pad text-center">
                <p class="text-3xl font-bold text-brand-800">6</p>
                <p class="text-xs uppercase tracking-wide text-slate-500">{{ __("Cities") }}</p>
            </div>
            <div class="card-pad text-center">
                <p class="text-3xl font-bold text-brand-800">40+</p>
                <p class="text-xs uppercase tracking-wide text-slate-500">{{ __("Brands supported") }}</p>
            </div>
            <div class="card-pad text-center">
                <p class="text-3xl font-bold text-brand-800">{{ __("25k+") }}</p>
                <p class="text-xs uppercase tracking-wide text-slate-500">{{ __("Customers served") }}</p>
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
