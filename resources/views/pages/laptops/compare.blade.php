<x-layouts.site title="Compare laptops" description="Compare refurbished laptops side by side." noindex>
    <div class="container-page py-8">
        <h1 class="text-2xl font-bold">{{ __("Compare laptops") }}</h1>
        @if ($products->isEmpty())
            <div class="card-pad mt-4 text-sm text-slate-600">Add up to 3 laptops from any product page to compare them here.
                <a href="{{ route('laptops.index') }}" class="ml-2 font-semibold text-brand-700 hover:underline">{{ __("Browse laptops →") }}</a>
            </div>
        @else
            <div class="card mt-4 overflow-x-auto">
                <table class="w-full min-w-[600px] text-sm">
                    <tbody class="divide-y divide-slate-100">
                        <tr><th class="w-40 bg-slate-50 px-4 py-3 text-left text-xs uppercase text-slate-500">{{ __("Laptop") }}</th>
                            @foreach ($products as $product)
                                <td class="px-4 py-3">
                                    <a href="{{ route('laptops.show', $product) }}" class="font-semibold text-brand-700 hover:underline">{{ $product->title }}</a>
                                    <form method="POST" action="{{ route('compare.toggle', $product) }}" class="mt-1">@csrf<button class="text-[11px] text-slate-500 hover:text-rose-600">{{ __("Remove") }}</button></form>
                                </td>
                            @endforeach
                        </tr>
                        @foreach (['Price' => fn ($p) => money($p->price), 'Processor' => fn ($p) => $p->cpu, 'RAM' => fn ($p) => $p->ram, 'Storage' => fn ($p) => trim($p->storage.' '.$p->storage_type), 'Display' => fn ($p) => trim($p->screen_size.' '.$p->resolution), 'Condition' => fn ($p) => $p->condition_type?->label(), 'Grade' => fn ($p) => $p->grade?->value, 'Battery health' => fn ($p) => $p->battery_health ? $p->battery_health.'%' : '—', 'Warranty' => fn ($p) => $p->isSourcePreview() ? 'Unconfirmed' : $p->warranty_months.' months'] as $label => $fn)
                            <tr><th class="bg-slate-50 px-4 py-2 text-left text-xs font-medium text-slate-500">{{ $label }}</th>
                                @foreach ($products as $product)<td class="px-4 py-2">{{ $fn($product) ?: '—' }}</td>@endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-layouts.site>
