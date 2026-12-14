@php($isCashfree = $gateway === 'cashfree')
<x-layouts.site :title="__('Complete payment')" :description="__('Complete your payment securely.')" noindex>
    <div class="container-page py-14">
        <div class="mx-auto max-w-md text-center">
            <h1 class="text-2xl font-bold">{{ __("Complete your payment") }}</h1>
            <p class="mt-2 text-sm text-slate-600">{{ ucfirst($type) }} · <strong>{{ $code }}</strong> · {{ money($payment->amount) }}</p>

            @if (session('error'))
                <div class="mt-4 rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ session('error') }}</div>
            @endif

            <div class="card-pad mt-6">
                <button id="pay-now" class="btn-accent w-full">Pay {{ money($payment->amount) }}</button>
                <p class="mt-3 text-xs text-slate-500">{{ __('Secured by :gateway. We never store card details.', ['gateway' => $isCashfree ? 'Cashfree' : 'Razorpay']) }}</p>
            </div>
        </div>
    </div>

    @push('scripts')
        @if ($isFake)
            <form id="fake-payment" method="POST" action="{{ route('payables.verify', [$type, $code]) }}">@csrf</form>
            <script>document.getElementById('pay-now').addEventListener('click', () => document.getElementById('fake-payment').requestSubmit());</script>
        @elseif ($isCashfree)
            <script src="{{ config('payments.cashfree.js_url', 'https://sdk.cashfree.com/js/v3/cashfree.js') }}"></script>
            <script>
                const cashfree = Cashfree({ mode: @json(config('payments.cashfree.environment', 'sandbox') === 'production' ? 'production' : 'sandbox') });
                const sessionId = @json($gatewayOrder['payment_session_id']);
                const verifyUrl = @json(route('payables.verify', [$type, $code]));

                function submitVerification() {
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = verifyUrl;
                    const token = document.createElement('input');
                    token.type = 'hidden'; token.name = '_token'; token.value = @json(csrf_token());
                    form.appendChild(token);
                    document.body.appendChild(form);
                    form.submit();
                }

                document.getElementById('pay-now').addEventListener('click', function () {
                    if (!sessionId) { submitVerification(); return; }
                    cashfree.checkout({ paymentSessionId: sessionId, redirectTarget: '_self' });
                });

                @if (request()->has('order_id')) submitVerification(); @endif
            </script>
        @else
            <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
            <script>
                document.getElementById('pay-now').addEventListener('click', function () {
                    const options = {
                        key: @json($gatewayOrder['key']),
                        amount: @json($gatewayOrder['amount']),
                        currency: 'INR',
                        name: @json(brand('name')),
                        description: @json(ucfirst($type).' '.$code),
                        order_id: @json($gatewayOrder['id']),
                        prefill: { name: @json(auth()->user()->name), contact: @json(auth()->user()->phone), email: @json(auth()->user()->email) },
                        theme: { color: @json(brand('primary_color', '#0F766E')) },
                        handler: function (response) {
                            const form = document.createElement('form');
                            form.method = 'POST';
                            form.action = @json(route('payables.verify', [$type, $code]));
                            const fields = {
                                _token: @json(csrf_token()),
                                razorpay_order_id: response.razorpay_order_id,
                                razorpay_payment_id: response.razorpay_payment_id,
                                razorpay_signature: response.razorpay_signature,
                            };
                            Object.entries(fields).forEach(([name, value]) => {
                                const input = document.createElement('input');
                                input.type = 'hidden'; input.name = name; input.value = value;
                                form.appendChild(input);
                            });
                            document.body.appendChild(form);
                            form.submit();
                        },
                    };
                    new Razorpay(options).open();
                });
            </script>
        @endif
    @endpush
</x-layouts.site>
