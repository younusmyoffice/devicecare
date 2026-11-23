<x-layouts.site title="My buyback requests" noindex>
    <div class="container-page grid gap-6 py-8 lg:grid-cols-[240px_1fr]">
        <x-site.account-nav />
        <div>
            <h1 class="text-2xl font-bold">{{ __("My buyback requests") }}</h1>
            @if (session('status'))<div class="mt-3 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('status') }}</div>@endif
            @if (session('error'))<div class="mt-3 rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ session('error') }}</div>@endif
            <div class="mt-4 space-y-2">
                @forelse ($requests as $item)
                    <div class="card p-4 text-sm">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p class="font-semibold">{{ $item->code }} · {{ $item->deviceModel?->fullName() }}</p>
                                <p class="text-xs text-slate-500">Estimate {{ money($item->estimated_price) }}{{ $item->final_price ? ' · Offer '.money($item->final_price) : '' }}</p>
                            </div>
                            <span class="rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-800">{{ $item->status->label() }}</span>
                        </div>
                        @if ($item->status === \App\Enums\BuybackStatus::OfferFinal)
                            <div class="mt-3 flex gap-2">
                                <form method="POST" action="{{ route('account.sell.accept', $item) }}">@csrf<button class="btn-primary btn-sm">{{ __("Accept offer") }}</button></form>
                                <form method="POST" action="{{ route('account.sell.reject', $item) }}">@csrf<button class="btn-outline btn-sm">{{ __("Decline") }}</button></form>
                            </div>
                        @endif
                    </div>
                @empty
                    <p class="card-pad text-sm text-slate-600">{{ __("No buyback requests.") }} <a href="{{ route('sell.quote') }}" class="font-semibold text-brand-700">{{ __("Get a quote \u2192") }}</a></p>
                @endforelse
            </div>
            <div class="mt-6">{{ $requests->links() }}</div>
        </div>
    </div>
</x-layouts.site>
