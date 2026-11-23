<x-filament-panels::page>
    <form wire:submit="save" class="space-y-6">
        {{ $this->form }}

        <x-filament::button type="submit">Save branding</x-filament::button>
    </form>

    <x-filament::section class="mt-6">
        <x-slot name="heading">Where this is used</x-slot>
        <p class="text-sm text-gray-600 dark:text-gray-400">
            Site header/footer, favicon and OG tags, PDF invoices/receipts/reports, transactional email
            header/footer and schema.org LocalBusiness data. Upload images to the public disk — the newest logo
            also overrides the default SVG.
        </p>
    </x-filament::section>
</x-filament-panels::page>
