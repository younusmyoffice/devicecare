<div class="grid gap-6 lg:grid-cols-[260px_1fr]">
    <aside class="card h-fit p-4">
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">{{ __("Filters") }}</h2>
            <button type="button" wire:click="clearFilters" class="text-xs font-medium text-brand-700 hover:underline">{{ __("Clear") }}</button>
        </div>

        <div class="mt-4 space-y-4">
            <div>
                <label class="label" for="f-brand">{{ __("Brand") }}</label>
                <select id="f-brand" wire:model.live="brand" class="input">
                    <option value="">{{ __("All brands") }}</option>
                    @foreach ($brands as $brand)
                        <option value="{{ $brand->slug }}">{{ $brand->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="label" for="f-condition">{{ __("Condition") }}</label>
                <select id="f-condition" wire:model.live="condition" class="input">
                    <option value="">{{ __("Any condition") }}</option>
                    @foreach ($conditions as $item)
                        <option value="{{ $item->value }}">{{ $item->label() }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="label" for="f-grade">{{ __("Grade") }}</label>
                <select id="f-grade" wire:model.live="grade" class="input">
                    <option value="">{{ __("Any grade") }}</option>
                    @foreach ($grades as $item)
                        <option value="{{ $item->value }}">{{ $item->label() }}</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="label" for="f-ram">{{ __("RAM") }}</label>
                    <select id="f-ram" wire:model.live="ram" class="input">
                        <option value="">{{ __("Any") }}</option>
                        @foreach ($rams as $value)
                            <option value="{{ $value }}">{{ $value }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label" for="f-storage">{{ __("Storage") }}</label>
                    <select id="f-storage" wire:model.live="storage" class="input">
                        <option value="">{{ __("Any") }}</option>
                        @foreach ($storages as $value)
                            <option value="{{ $value }}">{{ $value }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="label" for="f-cpu">{{ __("Processor") }}</label>
                <select id="f-cpu" wire:model.live="cpu" class="input">
                    <option value="">{{ __("Any processor") }}</option>
                    @foreach ($cpus as $value)
                        <option value="{{ $value }}">{{ $value }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="label" for="f-usage">{{ __("Best for") }}</label>
                <select id="f-usage" wire:model.live="usage" class="input">
                    <option value="">{{ __("Any use") }}</option>
                    @foreach (['student' => 'Student', 'office' => 'Office', 'gaming' => 'Gaming', 'design' => 'Design / editing'] as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="label" for="f-price">Max budget: {{ $maxPrice ? money($maxPrice * 100) : 'Any' }}</label>
                <input id="f-price" type="range" min="10000" max="{{ $maxAvailable }}" step="1000" wire:model.live.debounce.400ms="maxPrice" class="w-full accent-brand-700">
            </div>

            <label class="flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" wire:model.live="inStock" class="rounded border-slate-300 text-brand-700">
                In stock only
            </label>
        </div>
    </aside>

    <div>
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div class="flex w-full flex-col gap-2 sm:w-auto sm:flex-row sm:items-center">
                <label for="f-q" class="sr-only">{{ __('Search laptops') }}</label>
                <input
                    id="f-q"
                    type="search"
                    wire:model.live.debounce.400ms="q"
                    placeholder="{{ __('Search by model, CPU, RAM…') }}"
                    class="input w-full sm:w-64"
                >
                <p class="text-sm text-slate-600"><strong class="text-slate-900">{{ $products->total() }}</strong> {{ __("laptops available") }}</p>
            </div>
            <div class="flex items-center gap-2">
                <label for="f-sort" class="text-xs text-slate-500">{{ __("Sort by") }}</label>
                <select id="f-sort" wire:model.live="sort" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="recommended">{{ __("Recommended") }}</option>
                    <option value="price_asc">{{ __("Price: low to high") }}</option>
                    <option value="price_desc">{{ __("Price: high to low") }}</option>
                    <option value="battery">{{ __("Battery health") }}</option>
                    <option value="newest">{{ __("Newest") }}</option>
                </select>
            </div>
        </div>

        <div wire:loading.class="opacity-60" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @forelse ($products as $product)
                <x-product-card :product="$product" />
            @empty
                <div class="col-span-full card-pad text-center text-sm text-slate-600">
                    No laptops match these filters. <button type="button" wire:click="clearFilters" class="link">{{ __("Clear filters") }}</button>
                </div>
            @endforelse
        </div>

        <div class="mt-6">{{ $products->links() }}</div>
    </div>
</div>
