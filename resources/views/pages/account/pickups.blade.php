<x-layouts.site title="My scrap pickups" noindex>
    <div class="container-page grid gap-6 py-8 lg:grid-cols-[240px_1fr]">
        <x-site.account-nav />
        <div>
            <h1 class="text-2xl font-bold">{{ __("My scrap pickups") }}</h1>
            <div class="mt-4 space-y-2">
                @forelse ($pickups as $pickup)
                    <div class="card p-4 text-sm">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p class="font-semibold">{{ $pickup->code }}</p>
                                <p class="text-xs text-slate-500">{{ $pickup->items->count() }} item(s) · {{ $pickup->slot_date?->format('d M Y') ?? 'Slot pending' }}</p>
                            </div>
                            <div class="text-right">
                                <span class="rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-800">{{ $pickup->status->label() }}</span>
                                <p class="mt-1 text-xs text-slate-500">Final {{ $pickup->final_amount ? money($pickup->final_amount) : money($pickup->estimated_amount) }}</p>
                            </div>
                        </div>
                    </div>
                @empty
                    <p class="card-pad text-sm text-slate-600">{{ __("No pickups booked.") }} <a href="{{ route('ewaste.schedule') }}" class="font-semibold text-brand-700">{{ __("Schedule one \u2192") }}</a></p>
                @endforelse
            </div>
            <div class="mt-6">{{ $pickups->links() }}</div>
        </div>
    </div>
</x-layouts.site>
