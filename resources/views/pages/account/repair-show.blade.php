<x-layouts.site :title="'Repair '.$job->code" noindex>
    <div class="container-page grid gap-6 py-8 lg:grid-cols-[240px_1fr]">
        <x-site.account-nav />
        <div>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h1 class="text-2xl font-bold">{{ $job->code }}</h1>
                <span class="rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-800">{{ $job->status->label() }}</span>
            </div>
            @if (session('status'))<div class="mt-3 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('status') }}</div>@endif

            <div class="card-pad mt-4 grid gap-3 text-sm sm:grid-cols-2">
                <p><span class="text-slate-500">{{ __("Device:") }}</span> {{ $job->device_details['device'] ?? ($job->brand?->name.' '.$job->deviceModel?->name) }}</p>
                <p><span class="text-slate-500">{{ __("Mode:") }}</span> {{ $job->service_mode?->label() }}</p>
                <p><span class="text-slate-500">{{ __("Technician:") }}</span> {{ $job->technician?->name ?? 'Being assigned' }}</p>
                <p><span class="text-slate-500">{{ __("Warranty until:") }}</span> {{ $job->warranty_until?->format('d M Y') ?? '—' }}</p>
                <p><span class="text-slate-500">{{ __("Quote:") }}</span> {{ $job->quote_amount ? money($job->quote_amount) : 'Pending' }}</p>
                <p><span class="text-slate-500">{{ __("Total:") }}</span> {{ $job->invoiceTotal() ? money($job->invoiceTotal()) : '—' }}</p>
            </div>

            <div class="mt-4 flex flex-wrap gap-3">
                <a href="{{ route('repair.jobcard',$job) }}" class="underline">{{ __('Job card PDF') }}</a>
                @foreach($job->receipts as $receipt)
                    <a href="{{ route('receipt.download',$receipt) }}" class="underline">{{ __('Payment receipt') }} {{ $receipt->number() }}</a>
                @endforeach
            </div>
            @if ($job->canBill() && $job->amount_paid < $job->invoiceTotal())
                @if (app(\App\Services\Payments\PaymentManager::class)->checkoutAvailable())
                    <a href="{{ route('payables.pay', ['repair', $job->code]) }}" class="btn-accent mt-4">{{ __('Pay online now') }}</a>
                @else
                    <p class="mt-4 text-sm text-slate-600">{{ __('Pay by cash or UPI when you collect your device.') }}</p>
                @endif
            @endif

            @if ($job->diagnosis)
                <div class="card-pad mt-4 text-sm"><p class="font-semibold">{{ __("Diagnosis") }}</p><p class="mt-1 text-slate-600">{{ $job->diagnosis }}</p></div>
            @endif

            @if ($job->status === \App\Enums\RepairStatus::QuoteSent && $job->approval_token)
                <a href="{{ route('repair.quote.show', [$job->code, $job->approval_token]) }}" class="btn-accent mt-4">{{ __('Review & approve quote') }}</a>
            @endif

            <div class="card-pad mt-4">
                <h2 class="text-sm font-semibold">{{ __("Timeline") }}</h2>
                <ol class="mt-2 space-y-3 border-l border-slate-200 pl-4">
                    @foreach ($job->statusLogs as $log)
                        <li class="relative">
                            <span class="absolute -left-[21px] top-1 h-2 w-2 rounded-full bg-brand-600"></span>
                            <p class="text-sm font-medium">{{ \Illuminate\Support\Str::headline(is_object($log->status) ? $log->status->label() : (string) $log->status) }}</p>
                            <p class="text-xs text-slate-500">{{ $log->created_at->format('d M, h:i A') }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>

            @if (in_array($job->status, [\App\Enums\RepairStatus::Completed, \App\Enums\RepairStatus::Delivered], true))
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <form method="POST" action="{{ route('account.repairs.rate', $job) }}" class="card-pad">
                        @csrf
                        <h2 class="text-sm font-semibold">{{ __("Rate this repair") }}</h2>
                        <select aria-label="{{ __('Rating') }}" name="rating" class="input mt-2">
                            @for ($i = 5; $i >= 1; $i--)<option value="{{ $i }}" @selected($job->rating === $i)>{{ $i }} star{{ $i > 1 ? 's' : '' }}</option>@endfor
                        </select>
                        <textarea name="comment" rows="2" class="input mt-2" aria-label="{{ __('Tell us how it went') }}" placeholder="{{ __('Tell us how it went') }}">{{ $job->rating_comment }}</textarea>
                        <button class="btn-primary btn-sm mt-2">{{ __("Submit rating") }}</button>
                    </form>
                    <form method="POST" action="{{ route('account.repairs.warranty', $job) }}" class="card-pad">
                        @csrf
                        <h2 class="text-sm font-semibold">{{ __("Raise a warranty claim") }}</h2>
                        <textarea name="issue" rows="3" class="input mt-2" required aria-label="{{ __('Describe the issue') }}" placeholder="{{ __('Describe the issue') }}"></textarea>
                        <button class="btn-outline btn-sm mt-2">{{ __("Submit claim") }}</button>
                        @error('issue')<p class="error">{{ $message }}</p>@enderror
                    </form>
                </div>
            @endif
        </div>
    </div>
</x-layouts.site>
