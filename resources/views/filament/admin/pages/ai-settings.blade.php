<x-filament-panels::page>
    <form wire:submit="save" class="space-y-6">
        {{ $this->form }}

        <x-filament::button type="submit">Save AI settings</x-filament::button>
    </form>

</x-filament-panels::page>
