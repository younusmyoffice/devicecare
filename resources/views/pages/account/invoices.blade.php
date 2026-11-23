<x-layouts.site title="Invoices & certificates" noindex>
    <div class="container-page grid gap-6 py-8 lg:grid-cols-[240px_1fr]">
        <x-site.account-nav />
        <div>
            <h1 class="text-2xl font-bold">Invoices & certificates</h1>
            <h2 class="mt-5 text-sm font-semibold uppercase tracking-wide text-slate-500">{{ __("Invoices") }}</h2>
            <div class="mt-2 space-y-2">
                @forelse ($invoices as $invoice)
                    <div class="card flex flex-wrap items-center justify-between gap-2 p-4 text-sm">
                        <div>
                            <p class="font-semibold">{{ $invoice->number }}</p>
                            <p class="text-xs text-slate-500">{{ $invoice->issued_at?->format('d M Y') }} · {{ $invoice->customer_name }}</p>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="font-medium">{{ money($invoice->total) }}</span>
                            @if ($invoice->invoiceable instanceof \App\Models\Order)
                                <a href="{{ route('account.orders.invoice', $invoice->invoiceable) }}" class="text-xs font-semibold text-brand-700 hover:underline">{{ __("Download") }}</a>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="card-pad text-sm text-slate-600">{{ __("No invoices yet.") }}</p>
                @endforelse
            </div>
            <div class="mt-4">{{ $invoices->links() }}</div>

            <h2 class="mt-8 text-sm font-semibold uppercase tracking-wide text-slate-500">{{ __("Certificates") }}</h2>
            <div class="mt-2 space-y-2">
                @forelse ($certificates as $certificate)
                    <div class="card flex flex-wrap items-center justify-between gap-2 p-4 text-sm">
                        <div>
                            <p class="font-semibold">{{ $certificate->number }}</p>
                            <p class="text-xs text-slate-500">{{ $certificate->type?->label() }} · {{ $certificate->issued_at?->format('d M Y') }}</p>
                        </div>
                        <a href="{{ $certificate->verifyUrl() }}" class="text-xs font-semibold text-brand-700 hover:underline">{{ __("Verify") }}</a>
                    </div>
                @empty
                    <p class="card-pad text-sm text-slate-600">{{ __("No certificates yet.") }}</p>
                @endforelse
            </div>
        </div>
    </div>
</x-layouts.site>
