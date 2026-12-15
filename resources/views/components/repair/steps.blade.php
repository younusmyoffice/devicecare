@php
    $steps = [
        ['Book online', 'Choose your device and problem, then pick a shop visit or pickup slot.'],
        ['Free diagnosis', 'Our technician finds the fault and sends you a written quote.'],
        ['You approve', 'Work starts only after you approve the price. Decline and pay nothing.'],
        ['Repair and handover', 'We repair, test and return your device with a 30-day warranty.'],
    ];
@endphp
<section id="how-it-works" class="section bg-brand-50/60">
    <div class="container-page">
        <h2 class="section-title">{{ __('How it works') }}</h2>
        <ol class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($steps as $i => [$title, $copy])
                <li class="card relative p-5">
                    <span class="flex h-10 w-10 items-center justify-center rounded-full bg-brand-600 text-base font-bold text-white">{{ $i + 1 }}</span>
                    <h3 class="mt-4 text-base font-semibold text-slate-900">{{ __($title) }}</h3>
                    <p class="mt-1 text-sm text-slate-600">{{ __($copy) }}</p>
                </li>
            @endforeach
        </ol>
    </div>
</section>
