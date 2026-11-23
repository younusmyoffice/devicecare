<x-layouts.site title="Complete payment" description="Complete your payment securely." noindex>
    <div class="container-page py-14">
        <div class="mx-auto max-w-md text-center">
            <h1 class="text-2xl font-bold">{{ __("Complete your payment") }}</h1>
            <p class="mt-2 text-sm text-slate-600">{{ __("Order") }} <strong>{{ $order->code }}</strong> · {{ money($order->total) }}</p>

            @if (session('error'))
                <div class="mt-4 rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ session('error') }}</div>
            @endif

            <div class="card-pad mt-6">
                <button id="pay-now" class="btn-accent w-full">Pay {{ money($order->total) }}</button>
                <p class="mt-3 text-xs text-slate-500">{{ __("Payments are processed by Razorpay. We never store card details.") }}</p>
            </div>
        </div>
    </div>

    @push('scripts')
        <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
        <script>
            document.getElementById('pay-now').addEventListener('click', function () {
                const options = {
                    key: @json($gatewayOrder['key']),
                    amount: @json($gatewayOrder['amount']),
                    currency: @json($gatewayOrder['currency']),
                    name: @json(config('brand.name')),
                    description: @json('Order '.$order->code),
                    order_id: @json($gatewayOrder['id']),
                    prefill: { name: @json($order->customer_name), contact: @json($order->customer_phone), email: @json($order->customer_email) },
                    theme: { color: '#0F766E' },
                    handler: function (response) {
                        const form = document.createElement('form');
                        form.method = 'POST';
                        form.action = @json(route('checkout.verify', $order->code));
                        const fields = {
                            _token: @json(csrf_token()),
                            razorpay_order_id: response.razorpay_order_id,
                            razorpay_payment_id: response.razorpay_payment_id,
                            razorpay_signature: response.razorpay_signature,
                        };
                        Object.entries(fields).forEach(([name, value]) => {
                            const input = document.createElement('input');
                            input.type = 'hidden';
                            input.name = name;
                            input.value = value;
                            form.appendChild(input);
                        });
                        document.body.appendChild(form);
                        form.submit();
                    },
                };
                new Razorpay(options).open();
            });
        </script>
    @endpush
</x-layouts.site>
