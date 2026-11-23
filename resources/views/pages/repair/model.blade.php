<x-layouts.site :title="$brand->name.' '.$model->name.' repair price'" :description="'Transparent repair prices for '.$brand->name.' '.$model->name.'. Doorstep pickup, genuine parts, written warranty.'">
    <div class="container-page py-8">
        <nav class="text-xs text-slate-500"><a href="{{ route('repair.index') }}" class="hover:underline">{{ __("Repair") }}</a> / <a href="{{ route('repair.category', $category) }}" class="hover:underline">{{ $category->name }}</a> / <a href="{{ route('repair.brand', [$category, $brand]) }}" class="hover:underline">{{ $brand->name }}</a> / <span>{{ $model->name }}</span></nav>

        <div class="mt-2 flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-3xl font-bold">{{ $brand->name }} {{ $model->name }} repair</h1>
                <p class="mt-1 text-sm text-slate-600">{{ __("Fixed prices. Free diagnosis. 30\u2013180 day warranty depending on the repair.") }}</p>
            </div>
            <a href="{{ route('repair.book', ['model' => $model->slug]) }}" class="btn-primary">{{ __("Book this model") }}</a>
        </div>

        <div class="card mt-6 overflow-hidden">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr><th class="px-4 py-3">{{ __("Repair") }}</th><th class="px-4 py-3">{{ __("Price range") }}</th><th class="px-4 py-3">{{ __("Turnaround") }}</th><th class="px-4 py-3"></th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($prices as $row)
                        <tr>
                            <td class="px-4 py-3">
                                <p class="font-medium">{{ $row['service']->name }}</p>
                                <p class="text-xs text-slate-500">{{ $row['service']->description }}</p>
                            </td>
                            <td class="px-4 py-3 font-semibold">{{ money($row['price']['min']) }} – {{ money($row['price']['max']) }}</td>
                            <td class="px-4 py-3 text-xs text-slate-600">{{ $row['service']->turnaround_hours ?? 24 }}–48 hrs</td>
                            <td class="px-4 py-3 text-right"><a href="{{ route('repair.book', ['model' => $model->slug, 'service' => $row['service']->slug]) }}" class="text-xs font-semibold text-brand-700 hover:underline">{{ __("Book \u2192") }}</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="mt-3 text-xs text-slate-500">{{ __("Final price confirmed after free diagnosis. If you don't approve the quote, you pay nothing for diagnosis.") }}</p>
    </div>
</x-layouts.site>
