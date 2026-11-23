<x-layouts.site title="Order confirmed" description="Your DeviceCare order is confirmed." noindex>
    <div class="container-page py-12">
        <div class="mx-auto max-w-2xl text-center">
            <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" class="h-8 w-8"><path d="m5 13 4 4L19 7"/></svg>
            </div>
            <h1 class="mt-4 text-3xl font-bold">Thank you, {{ $order->customer_name }}!</h1>
            <p class="mt-2 text-sm text-slate-600">{{ __("Order") }} <strong>{{ $order->code }}</strong> is {{ $order->payment_status === \App\Enums\PaymentStatus::Paid ? 'paid and confirmed' : 'placed' }}. We'll email and SMS the tracking details once it ships.</p>
        </div>

        <div class="mx-auto mt-8 max-w-3xl">
            <div class="card divide-y divide-slate-100">
                @foreach ($order->items as $item)
                    <div class="flex items-center justify-between gap-3 p-4 text-sm">
                        <div>
                            <p class="font-medium">{{ $item->title }}</p>
                            <p class="text-xs text-slate-500">Qty {{ $item->qty }}</p>
                        </div>
                        <p class="font-semibold">{{ money($item->total) }}</p>
                    </div>
                @endforeach
                <div class="flex justify-between p-4 text-sm"><span class="text-slate-600">{{ __("Total") }}</span><span class="text-base font-bold">{{ money($order->total) }}</span></div>
            </div>

            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                <div class="card p-4 text-sm">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __("Shipping to") }}</p>
                    <p class="mt-1 font-medium">{{ $order->shipping_address['name'] ?? $order->customer_name }}</p>
                    <p class="text-xs text-slate-600">{{ $order->shipping_address['line1'] ?? '' }} {{ $order->shipping_address['line2'] ?? '' }}</p>
                    <p class="text-xs text-slate-600">{{ $order->shipping_address['city'] ?? '' }} — {{ $order->shipping_address['pincode'] ?? '' }}</p>
                </div>
                <div class="card p-4 text-sm">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __("Payment") }}</p>
                    <p class="mt-1 font-medium">{{ $order->payment_method?->label() }}</p>
                    <p class="text-xs text-slate-600">{{ $order->payment_status->label() }}</p>
                </div>
            </div>

            <div class="mt-6 flex flex-wrap justify-center gap-3">
                <a href="{{ route('account.orders.show', $order) }}" class="btn-primary">{{ __("View order") }}</a>
                <a href="{{ route('track.show', $order->code) }}" class="btn-outline">{{ __("Track") }}</a>
                <a href="{{ route('laptops.index') }}" class="btn-ghost">{{ __("Continue shopping") }}</a>
            </div>
        </div>
    </div>
</x-layouts.site>
