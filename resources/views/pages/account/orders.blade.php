<x-layouts.site title="My orders" noindex>
    <div class="container-page grid gap-6 py-8 lg:grid-cols-[240px_1fr]">
        <x-site.account-nav />
        <div>
            <h1 class="text-2xl font-bold">{{ __("My orders") }}</h1>
            <div class="mt-4 space-y-2">
                @forelse ($orders as $order)
                    <a href="{{ route('account.orders.show', $order) }}" class="card flex flex-wrap items-center justify-between gap-2 p-4 text-sm hover:border-brand-400">
                        <div>
                            <p class="font-semibold">{{ $order->code }}</p>
                            <p class="text-xs text-slate-500">{{ $order->created_at->format('d M Y') }} · {{ $order->payment_method?->label() }}</p>
                        </div>
                        <div class="text-right">
                            <p class="text-xs font-semibold text-brand-700">{{ $order->status->label() }}</p>
                            <p class="font-medium">{{ money($order->total) }}</p>
                        </div>
                    </a>
                @empty
                    <p class="card-pad text-sm text-slate-600">{{ __("No orders yet.") }} <a href="{{ route('laptops.index') }}" class="font-semibold text-brand-700">{{ __("Shop laptops \u2192") }}</a></p>
                @endforelse
            </div>
            <div class="mt-6">{{ $orders->links() }}</div>
        </div>
    </div>
</x-layouts.site>
