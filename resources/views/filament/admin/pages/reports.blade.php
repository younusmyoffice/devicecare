<x-filament-panels::page>
    @php($summary = $this->summary)

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="fi-section rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <p class="text-sm text-gray-500 dark:text-gray-400">Shop revenue</p>
            <p class="mt-1 text-2xl font-semibold text-gray-950 dark:text-white">{{ money($summary['order_revenue']) }}</p>
            <p class="text-xs text-gray-500">{{ $summary['order_count'] }} orders · GST {{ money($summary['tax_collected']) }}</p>
        </div>
        <div class="fi-section rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <p class="text-sm text-gray-500 dark:text-gray-400">Repair revenue</p>
            <p class="mt-1 text-2xl font-semibold text-gray-950 dark:text-white">{{ money($summary['repair_revenue']) }}</p>
            <p class="text-xs text-gray-500">{{ $summary['repair_count'] }} jobs booked</p>
        </div>
        <div class="fi-section rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <p class="text-sm text-gray-500 dark:text-gray-400">Buyback spend</p>
            <p class="mt-1 text-2xl font-semibold text-gray-950 dark:text-white">{{ money($summary['buyback_spend']) }}</p>
            <p class="text-xs text-gray-500">{{ $summary['buyback_count'] }} devices acquired</p>
        </div>
        <div class="fi-section rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <p class="text-sm text-gray-500 dark:text-gray-400">E-waste collected</p>
            <p class="mt-1 text-2xl font-semibold text-gray-950 dark:text-white">{{ number_format($summary['scrap_weight'], 1) }} kg</p>
            <p class="text-xs text-gray-500">{{ money($summary['scrap_spend']) }} paid · {{ $summary['scrap_count'] }} pickups</p>
        </div>
    </div>

    <div class="mt-6 flex flex-wrap items-end gap-4">
        <label class="text-sm font-medium text-gray-700 dark:text-gray-200">
            Month
            <select wire:model.live="month" class="mt-1 block rounded-lg border-gray-300 text-sm dark:border-white/10 dark:bg-gray-900">
                @foreach (range(1, 12) as $m)
                    <option value="{{ $m }}">{{ \Illuminate\Support\Carbon::create(null, $m, 1)->format('F') }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-sm font-medium text-gray-700 dark:text-gray-200">
            Year
            <select wire:model.live="year" class="mt-1 block rounded-lg border-gray-300 text-sm dark:border-white/10 dark:bg-gray-900">
                @foreach (range(now()->year, now()->year - 3) as $y)
                    <option value="{{ $y }}">{{ $y }}</option>
                @endforeach
            </select>
        </label>
        <a href="{{ route('admin.reports.gst', ['month' => $month, 'year' => $year]) }}"
           class="fi-btn rounded-lg bg-primary-600 px-4 py-2 text-sm font-semibold text-white hover:bg-primary-500">
            Download GST CSV
        </a>
        <span class="text-xs text-gray-500">{{ $summary['from']->format('d M Y') }} – {{ $summary['to']->format('d M Y') }}</span>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <div class="fi-section rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <h3 class="font-semibold text-gray-950 dark:text-white">Repairs by status</h3>
            <table class="mt-3 w-full text-sm">
                <tbody class="divide-y divide-gray-100 dark:divide-white/10">
                    @forelse ($summary['repairs_by_status'] as $status => $count)
                        <tr>
                            <td class="py-2 text-gray-600 dark:text-gray-300">{{ str($status)->replace('_', ' ')->title() }}</td>
                            <td class="py-2 text-right font-medium text-gray-950 dark:text-white">{{ $count }}</td>
                        </tr>
                    @empty
                        <tr><td class="py-2 text-gray-500">No repairs booked this month.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="fi-section rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <h3 class="font-semibold text-gray-950 dark:text-white">Technician performance</h3>
            <table class="mt-3 w-full text-sm">
                <tbody class="divide-y divide-gray-100 dark:divide-white/10">
                    @forelse ($summary['technicians'] as $row)
                        <tr>
                            <td class="py-2 text-gray-600 dark:text-gray-300">{{ $row->technician?->name ?? 'Unassigned' }}</td>
                            <td class="py-2 text-right text-gray-500">{{ $row->jobs }} jobs</td>
                            <td class="py-2 text-right font-medium text-gray-950 dark:text-white">{{ money((int) $row->revenue) }}</td>
                        </tr>
                    @empty
                        <tr><td class="py-2 text-gray-500">No assigned repairs this month.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="fi-section rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 lg:col-span-2">
            <h3 class="font-semibold text-gray-950 dark:text-white">Scrap by category</h3>
            <table class="mt-3 w-full text-sm">
                <tbody class="divide-y divide-gray-100 dark:divide-white/10">
                    @forelse ($summary['scrap_by_category'] as $row)
                        <tr>
                            <td class="py-2 text-gray-600 dark:text-gray-300">{{ str($row->category)->title() }}</td>
                            <td class="py-2 text-right text-gray-500">{{ number_format((float) $row->qty, 1) }} units/kg</td>
                            <td class="py-2 text-right font-medium text-gray-950 dark:text-white">{{ money((int) $row->revenue) }}</td>
                        </tr>
                    @empty
                        <tr><td class="py-2 text-gray-500">No paid pickups this month.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-filament-panels::page>
