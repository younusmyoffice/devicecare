<x-filament-panels::page>
    <form wire:submit="$refresh" class="flex flex-wrap items-end gap-3">
        <label>From <input type="date" required wire:model="from"></label>
        <label>Through <input type="date" required wire:model="through"></label>
        <label>City <select wire:model="city"><option value="">All cities</option>@foreach(\App\Models\City::orderBy('name')->get() as $area)<option value="{{ $area->id }}">{{ $area->name }}</option>@endforeach</select></label>
        <x-filament::button type="submit">Apply</x-filament::button>
        <x-filament::button wire:click="export" color="gray">Export CSV</x-filament::button>
    </form>
    @foreach($this->metrics() as $section => $metrics)
        <x-filament::section :heading="$section"><dl class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach($metrics as $name => $values)<div><dt class="font-semibold">{{ $name }}</dt><dd>
        @if(is_array($values))@forelse($values as $group => $n)<div>{{ $group }} · {{ $n }}</div>@empty<span>No records</span>@endforelse
        @else{{ $values }}@endif</dd></div>@endforeach
        </dl></x-filament::section>
    @endforeach
</x-filament-panels::page>
