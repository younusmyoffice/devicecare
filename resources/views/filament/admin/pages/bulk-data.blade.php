<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">Import catalogue data</x-slot>
        <x-slot name="description">
            CSV and XLSX are accepted. Foreign keys use human keys (brand slug, model slug, city slug).
            Preview first: the dry run validates every row and writes a CSV report without touching the database.
        </x-slot>

        <div class="grid gap-4 sm:grid-cols-2">
            <label class="block text-sm">
                <span class="mb-1 block font-medium">Dataset</span>
                <select wire:model.live="type" class="w-full rounded-lg border-gray-300 dark:border-white/10 dark:bg-gray-900">
                    @foreach ($this->typeOptions as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </label>

            <label class="block text-sm">
                <span class="mb-1 block font-medium">File (CSV, XLSX, XLS — max 10 MB)</span>
                <input type="file" wire:model="file" accept=".csv,.txt,.xlsx,.xls" class="w-full rounded-lg border border-gray-300 p-2 text-sm dark:border-white/10 dark:bg-gray-900">
                @error('file') <span class="mt-1 block text-xs text-danger-600">{{ $message }}</span> @enderror
            </label>
        </div>

        <div class="mt-4 flex flex-wrap items-center gap-3">
            <x-filament::button wire:click="preview" color="gray" icon="heroicon-o-eye">
                Dry run
            </x-filament::button>
            <x-filament::button wire:click="import" icon="heroicon-o-arrow-up-tray" wire:confirm="Import these rows into the database?">
                Import
            </x-filament::button>
            <span wire:loading class="text-xs text-gray-500">Working…</span>
        </div>

        <div class="mt-4 flex flex-wrap gap-4 text-sm">
            <a class="text-primary-600 underline" href="{{ url('/admin/bulk/'.$type.'/template.csv') }}">Download CSV template</a>
            <a class="text-primary-600 underline" href="{{ url('/admin/bulk/'.$type.'/export.csv') }}">Export current data (CSV)</a>
            <a class="text-primary-600 underline" href="{{ url('/admin/bulk/'.$type.'/export.xlsx') }}">Export current data (XLSX)</a>
        </div>
    </x-filament::section>

    @if ($result)
        <x-filament::section class="mt-6">
            <x-slot name="heading">Result</x-slot>

            <div class="grid gap-3 text-sm sm:grid-cols-4">
                <div class="rounded-lg bg-gray-50 p-3 dark:bg-white/5"><span class="block text-xs text-gray-500">Rows read</span><strong>{{ $result['rows'] ?? 0 }}</strong></div>
                <div class="rounded-lg bg-gray-50 p-3 dark:bg-white/5"><span class="block text-xs text-gray-500">Created</span><strong>{{ $result['created'] }}</strong></div>
                <div class="rounded-lg bg-gray-50 p-3 dark:bg-white/5"><span class="block text-xs text-gray-500">Updated</span><strong>{{ $result['updated'] }}</strong></div>
                <div class="rounded-lg bg-gray-50 p-3 dark:bg-white/5"><span class="block text-xs text-gray-500">Rows with errors</span><strong>{{ count($result['errors']) }}</strong></div>
            </div>

            @if (count($result['errors']) > 0)
                <div class="mt-4 max-h-64 overflow-auto rounded-lg border border-gray-200 text-xs dark:border-white/10">
                    <table class="w-full">
                        <thead class="bg-gray-50 text-left dark:bg-white/5">
                            <tr><th class="p-2">Row</th><th class="p-2">Problem</th></tr>
                        </thead>
                        <tbody>
                            @foreach (array_slice($result['errors'], 0, 100) as $error)
                                <tr class="border-t border-gray-100 dark:border-white/5">
                                    <td class="p-2">{{ $error['row'] }}</td>
                                    <td class="p-2">{{ implode('; ', $error['messages']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="mt-2 text-xs text-gray-500">Full report: <code>{{ $result['report_path'] }}</code> in the local disk (storage/app/private).</p>
            @endif
        </x-filament::section>
    @endif

    <x-filament::section class="mt-6">
        <x-slot name="heading">Operational exports</x-slot>
        <p class="text-sm text-gray-600 dark:text-gray-400">
            Orders, repairs, pickups and payouts are export-only datasets. Use the links above after selecting the dataset.
            GST reports remain available at <code>/admin/reports/gst.csv</code>.
        </p>
    </x-filament::section>
</x-filament-panels::page>
