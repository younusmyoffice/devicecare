<x-filament-panels::page>
    <form wire:submit="save" class="space-y-6">
        {{ $this->form }}

        <x-filament::button type="submit">Save service area</x-filament::button>
    </form>

    <x-filament::section class="mt-6">
        <x-slot name="heading">How the booking wizard uses this</x-slot>
        <p class="text-sm text-gray-600 dark:text-gray-400">
            A pincode in this list gets pickup and drop. Pincodes marked "outside Bengaluru city
            limits" get pickup and drop only when the switch is on. Any other pincode can still
            book a shop visit, and the wizard asks the customer to bring the device to the shop.
            The charge is shown before the customer confirms the booking.
        </p>
    </x-filament::section>
</x-filament-panels::page>
