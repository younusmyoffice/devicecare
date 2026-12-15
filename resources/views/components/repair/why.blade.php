@php
    $points = [
        ['Free diagnosis', 'We find the fault first. You pay nothing if you decide not to repair.', 'M9 12l2 2 4-4M12 3l7 4v5c0 4.5-3 8-7 9-4-1-7-4.5-7-9V7z'],
        ['Written quote first', 'You approve the exact price before any paid work begins. No hidden charges.', 'M7 3h7l5 5v13H7zM14 3v5h5M10 13h6M10 17h6'],
        ['30-day warranty', 'Repairs carry a 30-day warranty on the replaced part and our workmanship. Data services are excluded.', 'M12 3l2.6 5.3 5.9.9-4.3 4.1 1 5.8-5.2-2.7-5.2 2.7 1-5.8L3.5 9.2l5.9-.9z'],
        ['Pickup and drop', 'Our own staff collect and return your device across Bengaluru. No couriers.', 'M3 7h11v9H3zM14 10h4l3 3v3h-7M7 19a2 2 0 1 0 0-.1M17 19a2 2 0 1 0 0-.1'],
        ['Track every step', 'Follow your repair online, from booking to diagnosis, repair and handover.', 'M4 12h4l2-5 4 10 2-5h4'],
        ['Pay after repair', 'Pay by cash or UPI when you collect your device, with a numbered receipt.', 'M3 7h18v10H3zM3 11h18M7 15h3'],
    ];
@endphp
<section id="why-us" class="section bg-brand-900 text-white">
    <div class="container-page">
        <h2 class="text-2xl font-bold sm:text-3xl">{{ __('Why choose us') }}</h2>
        <p class="mt-2 max-w-2xl text-sm text-white/75 sm:text-base">{{ __('A local Bengaluru workshop that explains the fault, agrees the price with you and stands behind the work.') }}</p>
        <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($points as [$title, $copy, $path])
                <div class="rounded-2xl bg-white/10 p-5 ring-1 ring-white/10">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-accent-400 text-brand-950">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-6 w-6" aria-hidden="true"><path d="{{ $path }}"/></svg>
                    </span>
                    <h3 class="mt-4 text-base font-semibold">{{ __($title) }}</h3>
                    <p class="mt-1 text-sm text-white/75">{{ __($copy) }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>
