<x-layouts.site title="My account" noindex>
    <div class="container-page grid gap-6 py-8 lg:grid-cols-[240px_1fr]">
        <x-site.account-nav />
        <div>
            <h1 class="text-2xl font-bold">Hello, {{ $user->name }}</h1>
            <p class="mt-1 text-sm text-slate-600">{{ __("Reward points:") }} <strong>{{ $counts['points'] }}</strong></p>

            <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
                @php
                    $cards = [];
                    if (feature_enabled('repairs')) { $cards[] = ['Repairs', 'repairs', $counts['repairs']]; }
                    if (feature_enabled('shop')) { $cards[] = ['Orders', 'orders', $counts['orders']]; }
                    if (feature_enabled('buyback')) { $cards[] = ['Buybacks', 'sell', $counts['buybacks']]; }
                    if (feature_enabled('scrap')) { $cards[] = ['Pickups', 'pickups', $counts['pickups']]; }
                @endphp
                @foreach ($cards as [$label, $route, $count])
                    <a href="{{ route('account.'.$route) }}" class="card p-4">
                        <p class="text-xs uppercase tracking-wide text-slate-500">{{ $label }}</p>
                        <p class="mt-1 text-2xl font-bold text-brand-800">{{ $count }}</p>
                    </a>
                @endforeach
            </div>

            @if (feature_enabled('repairs'))
                <section class="mt-6">
                    <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">{{ __("Active repairs") }}</h2>
                    @forelse ($activeRepairs as $job)
                        <a href="{{ route('account.repairs.show', $job) }}" class="card mt-2 flex items-center justify-between p-4 text-sm hover:border-brand-400">
                            <span>{{ $job->code }} · {{ $job->deviceModel?->name ?? 'Device' }}</span>
                            <span class="text-xs font-semibold text-brand-700">{{ $job->status->label() }}</span>
                        </a>
                    @empty
                        <div class="card-pad mt-2 text-sm text-slate-600">
                            <p>{{ __("No active repairs.") }}</p>
                            <p class="mt-2">
                                <a href="{{ route('repair.book') }}" class="font-semibold text-brand-700">{{ __("Book a repair →") }}</a>
                                <span class="mx-1 text-slate-300">·</span>
                                <a href="mailto:{{ brand('email') }}" class="font-semibold text-brand-700">{{ __("Ask a question") }}</a>
                            </p>
                        </div>
                    @endforelse
                </section>
            @endif

            @if (feature_enabled('shop'))
                <section class="mt-6">
                    <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">{{ __("Recent orders") }}</h2>
                    @forelse ($recentOrders as $order)
                        <a href="{{ route('account.orders.show', $order) }}" class="card mt-2 flex items-center justify-between p-4 text-sm hover:border-brand-400">
                            <span>{{ $order->code }} · {{ $order->items->count() }} item(s)</span>
                            <span class="font-medium">{{ money($order->total) }}</span>
                        </a>
                    @empty
                        <div class="card-pad mt-2 text-sm text-slate-600">
                            <p>{{ __("No orders yet.") }}</p>
                            <p class="mt-2"><a href="{{ route('laptops.index') }}" class="font-semibold text-brand-700">{{ __("Shop laptops →") }}</a></p>
                        </div>
                    @endforelse
                </section>
            @endif

            <x-pwa-install-section compact class="mt-6" />
        </div>
    </div>
</x-layouts.site>
