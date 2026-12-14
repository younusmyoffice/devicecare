<div class="mx-auto w-full max-w-2xl px-4 py-6 sm:py-10">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <h1 class="text-xl font-semibold text-slate-900">
                {{ $stage === 'intake' ? 'Record device intake' : 'Record device handover' }}
            </h1>
            <p class="mt-1 text-sm text-slate-600">
                {{ $job->code }} · {{ $job->deviceLabel() }}
            </p>
        </div>
        <a href="{{ route('repair.jobcard', $job->code) }}" class="rounded-md border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700">
            Job card PDF
        </a>
    </div>

    @if ($statusMessage)
        <p class="mt-4 rounded-md bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">{{ $statusMessage }}</p>
    @endif

    @if ($locked)
        <p class="mt-4 rounded-md bg-amber-50 px-4 py-3 text-sm text-amber-900">
            This record is read-only. Ask an admin to correct it.
        </p>
    @endif

    <div class="mt-6 space-y-5 rounded-lg border border-slate-200 bg-white p-4">
        <div>
            <label for="conditionNotes" class="block text-sm font-medium text-slate-800">Condition notes (required)</label>
            <textarea id="conditionNotes" rows="3" wire:model="conditionNotes" @disabled($locked)
                class="mt-1 w-full rounded-md border-slate-300 text-base" placeholder="Screen, keyboard, body, ports"></textarea>
            @error('conditionNotes') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="visibleDamage" class="block text-sm font-medium text-slate-800">Visible damage</label>
            <textarea id="visibleDamage" rows="2" wire:model="visibleDamage" @disabled($locked)
                class="mt-1 w-full rounded-md border-slate-300 text-base" placeholder="Dents, cracks, missing keys — or none"></textarea>
            @error('visibleDamage') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="accessories" class="block text-sm font-medium text-slate-800">Accessories received</label>
            <input id="accessories" type="text" wire:model="accessories" @disabled($locked)
                class="mt-1 w-full rounded-md border-slate-300 text-base" placeholder="Charger, bag, mouse (comma separated)">
            @error('accessories') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="serialNumber" class="block text-sm font-medium text-slate-800">Serial number</label>
            <input id="serialNumber" type="text" wire:model="serialNumber" @disabled($locked)
                class="mt-1 w-full rounded-md border-slate-300 text-base">
            @error('serialNumber') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="estimatedValue" class="block text-sm font-medium text-slate-800">Estimated device value (₹, required)</label>
            <input id="estimatedValue" type="number" step="0.01" min="1" wire:model="estimatedValue" @disabled($locked)
                class="mt-1 w-full rounded-md border-slate-300 text-base" inputmode="decimal">
            <p class="mt-1 text-xs text-slate-500">This amount is our custody limit for the device.</p>
            @error('estimatedValue') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <p class="text-sm font-medium text-slate-800">Photos (at least 2)</p>
            @if ($existingPhotos !== [])
                <p class="mt-1 text-xs text-slate-500">{{ count($existingPhotos) }} photo(s) on file.</p>
            @endif
            @unless ($locked)
                <input aria-label="Device photos" type="file" wire:model="newPhotos" multiple accept="image/jpeg,image/png,image/webp"
                    class="mt-2 block w-full text-sm text-slate-700">
                <p class="mt-1 text-xs text-slate-500">{{ count($newPhotos) }} new photo(s) selected.</p>
                @error('newPhotos') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                @error('photos') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            @endunless
        </div>

        @unless ($locked)
            <button type="button" wire:click="save" wire:loading.attr="disabled"
                class="w-full rounded-md bg-teal-700 px-4 py-3 text-base font-semibold text-white">
                {{ $record ? 'Save correction' : 'Save record' }}
            </button>
        @endunless
    </div>

    @if ($record)
        <p class="mt-4 text-xs text-slate-500">
            Recorded by {{ $record->recordedBy?->name ?? 'staff' }} on {{ $record->recorded_at?->format('d M Y, H:i') }}.
        </p>
    @endif
</div>
