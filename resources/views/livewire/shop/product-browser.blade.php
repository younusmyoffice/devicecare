<div class="grid gap-6 lg:grid-cols-[260px_1fr]">
    <aside class="card h-fit p-4">
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Filters</h2>
            <button type="button" wire:click="clearFilters" class="text-xs font-medium text-brand-700 hover:underline">Clear</button>
        </div>

        <div class="mt-4 space-y-4">
            <div>
                <label class="label" for="f-brand">Brand</label>
                <select id="f-brand" wire:model.live="brand" class="input">
                    <option value="">All brands</option>
                    @foreach ($brands as $brand)
                        <option value="{{ $brand->slug }}">{{ $brand->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="label" for="f-condition">Condition</label>
                <select id="f-condition" wire:model.live="condition" class="input">
                    <option value="">Any condition</option>
                    @foreach ($conditions as $item)
                        <option value="{{ $item->value }}">{{ $item->label() }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="label" for="f-grade">Grade</label>
                <select id="f-grade" wire:model.live="grade" class="input">
                    <option value="">Any grade</option>
                    @foreach ($grades as $item)
                        <option value="{{ $item->value }}">{{ $item->label() }}</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="label" for="f-ram">RAM</label>
                    <select id="f-ram" wire:model.live="ram" class="input">
                        <option value="">Any</option>
                        @foreach ($rams as $value)
                            <option value="{{ $value }}">{{ $value }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label" for="f-storage">Storage</label>
                    <select id="f-storage" wire:model.live="storage" class="input">
                        <option value="">Any</option>
                        @foreach ($storages as $value)
                            <option value="{{ $value }}">{{ $value }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="label" for="f-cpu">Processor</label>
                <select id="f-cpu" wire:model.live="cpu" class="input">
                    <option value="">Any processor</option>
                    @foreach ($cpus as $value)
                        <option value="{{ $value }}">{{ $value }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="label" for="f-usage">Best for</label>
                <select id="f-usage" wire:model.live="usage" class="input">
                    <option value="">Any use</option>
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
            <p class="text-sm text-slate-600"><strong class="text-slate-900">{{ $products->total() }}</strong> laptops available</p>
            <div class="flex items-center gap-2">
                <label for="f-sort" class="text-xs text-slate-500">Sort by</label>
                <select id="f-sort" wire:model.live="sort" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="recommended">Recommended</option>
                    <option value="price_asc">Price: low to high</option>
                    <option value="price_desc">Price: high to low</option>
                    <option value="battery">Battery health</option>
                    <option value="newest">Newest</option>
                </select>
            </div>
        </div>

        <div wire:loading.class="opacity-60" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @forelse ($products as $product)
                <x-product-card :product="$product" />
            @empty
                <div class="col-span-full card-pad text-center text-sm text-slate-600">
                    No laptops match these filters. <button type="button" wire:click="clearFilters" class="link">Clear filters</button>
                </div>
            @endforelse
        </div>

        <div class="mt-6">{{ $products->links() }}</div>
    </div>
</div>
