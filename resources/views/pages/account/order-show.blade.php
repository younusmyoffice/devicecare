<x-layouts.site :title="'Order '.$order->code" noindex>
    <div class="container-page grid gap-6 py-8 lg:grid-cols-[240px_1fr]">
        <x-site.account-nav />
        <div>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h1 class="text-2xl font-bold">{{ $order->code }}</h1>
                <span class="rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-800">{{ $order->status->label() }}</span>
            </div>
            @if (session('status'))<div class="mt-3 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('status') }}</div>@endif
            @if (session('error'))<div class="mt-3 rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ session('error') }}</div>@endif

            <div class="card mt-4 divide-y divide-slate-100">
                @foreach ($order->items as $item)
                    <div class="flex justify-between gap-3 p-4 text-sm"><span>{{ $item->title }} × {{ $item->qty }}</span><span class="font-medium">{{ money($item->total) }}</span></div>
                @endforeach
                <div class="flex justify-between p-4 text-sm"><span class="text-slate-600">{{ __("Total") }}</span><span class="font-bold">{{ money($order->total) }}</span></div>
            </div>

            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                <div class="card-pad text-sm">
                    <p class="text-xs font-semibold uppercase text-slate-500">{{ __("Shipping address") }}</p>
                    <p class="mt-1">{{ $order->shipping_address['name'] ?? '' }}</p>
                    <p class="text-xs text-slate-600">{{ $order->shipping_address['line1'] ?? '' }}, {{ $order->shipping_address['city'] ?? '' }} — {{ $order->shipping_address['pincode'] ?? '' }}</p>
                </div>
                <div class="card-pad text-sm">
                    <p class="text-xs font-semibold uppercase text-slate-500">{{ __("Payment") }}</p>
                    <p class="mt-1">{{ $order->payment_method?->label() }} · {{ $order->payment_status->label() }}</p>
                    @if ($order->tracking_no)<p class="mt-1 text-xs text-slate-600">{{ $order->courier }} · {{ $order->tracking_no }}</p>@endif
                </div>
            </div>

            <div class="mt-4 flex flex-wrap gap-3">
                <a href="{{ route('account.orders.invoice', $order) }}" class="btn-outline btn-sm">{{ __("Download invoice") }}</a>
                @if ($order->status === \App\Enums\OrderStatus::Delivered)
                    <form method="POST" action="{{ route('account.orders.return', $order) }}">@csrf<button class="btn-ghost btn-sm">{{ __("Request return") }}</button></form>
                @endif
            </div>
        </div>
    </div>
</x-layouts.site>
