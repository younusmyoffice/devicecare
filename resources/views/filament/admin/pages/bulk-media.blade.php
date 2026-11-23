<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">Upload product photos</x-slot>
        <x-slot name="description">
            Name each file with the product SKU first, for example <code>DC-LAP-001_front.jpg</code>.
            Files inside a ZIP may also sit in a folder named after the SKU. Every image is converted to WebP and
            appended to the product gallery with alt text.
        </x-slot>

        <div class="grid gap-4 sm:grid-cols-2">
            <label class="block text-sm">
                <span class="mb-1 block font-medium">Images (JPG, PNG, WebP — up to 8 MB each)</span>
                <input type="file" wire:model="photos" multiple accept="image/jpeg,image/png,image/webp" class="w-full rounded-lg border border-gray-300 p-2 text-sm dark:border-white/10 dark:bg-gray-900">
                @error('photos.*') <span class="mt-1 block text-xs text-danger-600">{{ $message }}</span> @enderror
            </label>

            <label class="block text-sm">
                <span class="mb-1 block font-medium">Or a ZIP archive (max 20 MB)</span>
                <input type="file" wire:model="zip" accept=".zip" class="w-full rounded-lg border border-gray-300 p-2 text-sm dark:border-white/10 dark:bg-gray-900">
                @error('zip') <span class="mt-1 block text-xs text-danger-600">{{ $message }}</span> @enderror
            </label>

            <label class="block text-sm sm:col-span-2">
                <span class="mb-1 block font-medium">Alt text prefix (optional — defaults to the product title)</span>
                <input type="text" wire:model="altPrefix" maxlength="190" class="w-full rounded-lg border border-gray-300 p-2 text-sm dark:border-white/10 dark:bg-gray-900">
            </label>
        </div>

        <div class="mt-4 flex items-center gap-3">
            <x-filament::button wire:click="import" icon="heroicon-o-arrow-up-tray">Convert &amp; attach</x-filament::button>
            <span wire:loading class="text-xs text-gray-500">Uploading and converting…</span>
        </div>
    </x-filament::section>

    @if ($result)
        <x-filament::section class="mt-6">
            <x-slot name="heading">Result</x-slot>
            <p class="text-sm"><strong>{{ $result['imported'] }}</strong> photo(s) attached.</p>

            @if (count($result['skipped']) > 0)
                <ul class="mt-3 list-disc space-y-1 pl-5 text-xs text-danger-600">
                    @foreach ($result['skipped'] as $reason)
                        <li>{{ $reason }}</li>
                    @endforeach
                </ul>
            @endif
        </x-filament::section>
    @endif
</x-filament-panels::page>
