<x-layouts.site :repair-services="$prices->pluck('service.name')->unique()->values()->all()" :title="$brand->name.' '.$model->name.' Repair Prices in Bengaluru'" :description="'Check starting prices for '.$brand->name.' '.$model->name.' repairs in Bengaluru. Visit our workshop or book pickup and drop for a free diagnosis.'" :noindex="$model->isCatchAll()">
    <div class="container-page py-8">
        <nav class="text-xs text-slate-500"><a href="{{ route('repair.index') }}" class="hover:underline">{{ __("Repair") }}</a> / <a href="{{ route('repair.category', $category) }}" class="hover:underline">{{ $category->name }}</a> / <a href="{{ route('repair.brand', [$category, $brand]) }}" class="hover:underline">{{ $brand->name }}</a> / <span>{{ $model->name }}</span></nav>

        <div class="mt-2 flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-3xl font-bold">{{ $brand->name }} {{ $model->name }} repair</h1>
                <p class="mt-1 text-sm text-slate-600">{{ __("Free diagnosis. The final price is set by a written quote after diagnosis.") }}</p>
            </div>
            <a href="{{ route('repair.book', ['model' => $model->slug]) }}" class="btn-primary">{{ __("Book this model") }}</a>
        </div>

        <div class="card mt-6 overflow-hidden">
            <table class="w-full text-sm">
                <caption class="px-4 py-3 text-left font-semibold">{{ __('Repair costs for :device in Bengaluru', ['device' => $brand->name.' '.$model->name]) }}</caption>
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr><th class="px-4 py-3">{{ __("Repair") }}</th><th class="px-4 py-3">{{ __("Price range") }}</th><th class="px-4 py-3">{{ __("Turnaround") }}</th><th class="px-4 py-3"></th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($prices as $row)
                        <tr>
                            <td class="px-4 py-3">
                                <div class="flex items-start gap-3">
                                    <img src="{{ $row['service']->imageUrl() }}" alt="" width="64" height="48" loading="lazy" class="h-12 w-16 shrink-0 rounded-lg">
                                    <div>
                                        <p class="font-medium">{{ $row['service']->name }}</p>
                                        <p class="text-xs text-slate-500">{{ $row['service']->description }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 font-semibold">{{ money($row['price']['min']) }} – {{ money($row['price']['max']) }}</td>
                            <td class="px-4 py-3 text-xs text-slate-600">{{ $row['service']->turnaround ?: '3–5 days' }}</td>
                            <td class="px-4 py-3 text-right"><a href="{{ route('repair.book', ['model' => $model->slug, 'service' => $row['service']->slug]) }}" class="text-xs font-semibold text-brand-700 hover:underline">{{ __("Book →") }}</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="mt-3 text-xs text-slate-500">{{ __("Final price confirmed after free diagnosis. If you don't approve the quote, you pay nothing for diagnosis.") }}</p>
    </div>
</x-layouts.site>
