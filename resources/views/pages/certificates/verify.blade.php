<x-layouts.site title="Verify certificate {{ $number }}" description="Verify a DeviceCare data destruction or recycling certificate." noindex>
    <div class="container-page py-12">
        <div class="mx-auto max-w-lg">
            <h1 class="text-2xl font-bold">{{ __("Certificate verification") }}</h1>
            @if ($certificate)
                <div class="card-pad mt-5">
                    <span class="inline-flex rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-700">{{ __("Valid certificate") }}</span>
                    <dl class="mt-4 space-y-2 text-sm">
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">{{ __("Number") }}</dt><dd class="font-medium">{{ $certificate->number }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">{{ __("Type") }}</dt><dd class="font-medium">{{ $certificate->type?->label() ?? $certificate->type }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">{{ __("Issued") }}</dt><dd class="font-medium">{{ $certificate->issued_at?->format('d M Y') ?? $certificate->created_at->format('d M Y') }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">{{ __("Issued to") }}</dt><dd class="font-medium">{{ data_get($certificate->meta, 'issued_to') ?? data_get($certificate->data, 'issued_to') ?? '—' }}</dd></div>
                    </dl>
                </div>
            @else
                <div class="card-pad mt-5">
                    <span class="inline-flex rounded-full bg-rose-100 px-3 py-1 text-xs font-semibold text-rose-700">{{ __("Not found") }}</span>
                    <p class="mt-3 text-sm text-slate-600">{{ __("We could not find a certificate with the number") }} <strong>{{ $number }}</strong>{{ __(". Check the number on the document or contact us.") }}</p>
                    <a href="{{ route('contact') }}" class="btn-outline mt-4">{{ __("Contact support") }}</a>
                </div>
            @endif
        </div>
    </div>
</x-layouts.site>
