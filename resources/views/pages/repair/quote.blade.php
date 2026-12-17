<x-layouts.site title="Approve repair quote" description="Review and approve your repair quote." noindex>
    <div class="container-page py-10">
        <div class="mx-auto max-w-3xl">
            <p class="text-xs font-semibold uppercase tracking-wide text-brand-700">Repair {{ $job->code }}</p>
            <h1 class="mt-1 text-2xl font-bold">{{ __("Your repair quote") }}</h1>

            @if (session('status'))
                <div class="mt-4 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('status') }}</div>
            @endif

            <div class="card-pad mt-5">
                <div class="flex flex-wrap justify-between gap-3">
                    <div>
                        <p class="text-sm font-semibold">{{ $job->device_details['device'] ?? 'Device' }}</p>
                        <p class="text-xs text-slate-500">Status: {{ $job->status->label() }}</p>
                    </div>
                    <div class="text-right">
                        <p class="text-2xl font-bold">{{ money($job->quote_amount) }}</p>
                        @if ($job->quote_amount !== null)
                            <a href="{{ route('repair.quote.pdf', [$job->code, $job->approval_token]) }}" class="text-xs font-semibold text-teal-700 underline">{{ __('Download quotation PDF') }}</a>
                        @endif
                    </div>
                </div>

                @if ($job->diagnosis)
                    <div class="mt-4 rounded-xl bg-slate-50 p-4 text-sm">
                        <p class="font-semibold">{{ __("Diagnosis") }}</p>
                        <p class="mt-1 text-slate-600">{{ $job->diagnosis }}</p>
                    </div>
                @endif

                @if ($job->isOutcomeUncertain())
                    <div class="mt-4 rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900" role="alert">
                        <p class="font-semibold">{{ __('Uncertain outcome') }}</p>
                        <p class="mt-1">{{ $job->uncertain_reason }}</p>
                        <p class="mt-2">{{ __('The fault may return. This charge is not refundable. The 30-day warranty still covers the replaced part and our workmanship.') }}</p>
                        <a href="{{ route('pages.show', 'refund-policy') }}" class="mt-2 inline-block font-semibold underline">{{ __('Refund Policy') }}</a>
                    </div>
                @endif

                @if ($job->services->isNotEmpty())
                    <table class="mt-4 w-full text-sm">
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($job->services as $line)
                                <tr><td class="py-2">{{ $line->name ?? $line->service?->name }}</td><td class="py-2 text-right font-medium">{{ money($line->total ?? $line->price) }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif

                @if ($job->status === \App\Enums\RepairStatus::QuoteSent)
                    <div class="mt-6 flex flex-wrap gap-3">
                        <form method="POST" action="{{ route('repair.quote.approve', [$job->code, $job->approval_token]) }}" class="w-full">
                            @csrf
                            @if ($job->isOutcomeUncertain())
                                <label class="mb-3 flex items-start gap-2 rounded-lg bg-amber-50 p-3 text-sm text-amber-900">
                                    <input type="checkbox" name="outcome_ack" value="1" class="mt-1" required>
                                    <span>{{ __('I understand this repair may not last and the charge is not refundable.') }}</span>
                                </label>
                                @error('outcome_ack') <p class="mb-2 text-sm text-red-600">{{ $message }}</p> @enderror
                            @endif
                            <button class="btn-primary">{{ __('Approve & start repair') }}</button>
                        </form>
                        <form method="POST" action="{{ route('repair.quote.reject', [$job->code, $job->approval_token]) }}">
                            @csrf
                            <button class="btn-outline">{{ __("Decline quote") }}</button>
                        </form>
                    </div>
                    <p class="mt-3 text-xs text-slate-500">{{ __("Approving authorises the technician to proceed. Payment is collected after the repair is completed and tested.") }}</p>
                @else
                    <p class="mt-4 text-sm text-slate-600">This quote is {{ $job->status === \App\Enums\RepairStatus::Approved ? 'approved' : 'closed' }}. Track progress from your account.</p>
                    @if ($job->status === \App\Enums\RepairStatus::Approved && $job->payment_status !== \App\Enums\PaymentStatus::Paid && auth()->id() === $job->user_id)
                        @if (app(\App\Services\Payments\PaymentManager::class)->checkoutAvailable())
                            <a href="{{ route('payables.pay', ['repair', $job->code]) }}" class="btn btn-accent mt-3">{{ __("Pay online now") }}</a>
                        @else
                            <p class="mt-3 text-sm text-slate-600">{{ __('Pay by cash or UPI when you collect your device.') }}</p>
                        @endif
                    @endif
                @endif
            </div>
        </div>
    </div>
</x-layouts.site>
