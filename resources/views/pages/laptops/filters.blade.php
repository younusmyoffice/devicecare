<div class="grid gap-6 lg:grid-cols-[260px_1fr]">
    <aside class="card h-fit p-4">
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">{{ __("Filters") }}</h2>
            <button type="button" onclick="location.assign(@js(route('laptops.index')))" class="text-xs font-medium text-brand-700 hover:underline">{{ __("Clear") }}</button>
        </div>

        <div class="mt-4 space-y-4">
            <div>
                <label class="label" for="f-brand">{{ __("Brand") }}</label>
                <select id="f-brand" data-filter="brand" class="input">
                    <option value="">{{ __("All brands") }}</option>
                    @foreach ($brands as $brand)
                        <option value="{{ $brand->slug }}" @selected($filters['brand'] === $brand->slug)>{{ $brand->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="label" for="f-condition">{{ __("Condition") }}</label>
                <select id="f-condition" data-filter="condition" class="input">
                    <option value="">{{ __("Any condition") }}</option>
                    @foreach ($conditions as $item)
                        <option value="{{ $item->value }}" @selected($filters['condition'] === $item->value)>{{ $item->label() }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="label" for="f-grade">{{ __("Grade") }}</label>
                <select id="f-grade" data-filter="grade" class="input">
                    <option value="">{{ __("Any grade") }}</option>
                    @foreach ($grades as $item)
                        <option value="{{ $item->value }}" @selected($filters['grade'] === $item->value)>{{ $item->label() }}</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="label" for="f-ram">{{ __("RAM") }}</label>
                    <select id="f-ram" data-filter="ram" class="input">
                        <option value="">{{ __("Any") }}</option>
                        @foreach ($rams as $value)
                            <option value="{{ $value }}" @selected($filters['ram'] === $value)>{{ $value }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label" for="f-storage">{{ __("Storage") }}</label>
                    <select id="f-storage" data-filter="storage" class="input">
                        <option value="">{{ __("Any") }}</option>
                        @foreach ($storages as $value)
                            <option value="{{ $value }}" @selected($filters['storage'] === $value)>{{ $value }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="label" for="f-cpu">{{ __("Processor") }}</label>
                <input id="f-cpu" type="search" data-filter="cpu" value="{{ $filters['cpu'] }}" class="input" placeholder="{{ __('Any processor') }}">
            </div>

            <div>
                <label class="label" for="f-usage">{{ __("Best for") }}</label>
                <select id="f-usage" data-filter="usage" class="input">
                    <option value="">{{ __("Any use") }}</option>
                    @foreach (['student' => 'Student', 'office' => 'Office', 'gaming' => 'Gaming', 'design' => 'Design / editing'] as $value => $label)
                        <option value="{{ $value }}" @selected($filters['usage'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="label" for="f-price">Max budget: {{ $maxPrice ? money($maxPrice * 100) : 'Any' }}</label>
                <input id="f-price" type="range" min="10000" max="{{ $maxAvailable }}" step="1000" data-filter="maxPrice" value="{{ $filters['maxPrice'] }}" class="w-full accent-brand-700">
            </div>

            <label class="flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" data-filter="inStock" @checked($filters['inStock']) class="rounded border-slate-300 text-brand-700">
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
                    data-filter="q" value="{{ $filters['q'] }}"
                    placeholder="{{ __('Search by model, CPU, RAM…') }}"
                    class="input w-full sm:w-64"
                >
                <p class="text-sm text-slate-600"><strong class="text-slate-900">{{ $products->total() }}</strong> {{ __("laptops listed") }}</p>
            </div>
            <div class="flex items-center gap-2">
                <label for="f-sort" class="text-xs text-slate-500">{{ __("Sort by") }}</label>
                <select id="f-sort" data-filter="sort" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="recommended" @selected($filters['sort'] === 'recommended')>{{ __("Recommended") }}</option>
                    <option value="price_asc" @selected($filters['sort'] === 'price_asc')>{{ __("Price: low to high") }}</option>
                    <option value="price_desc" @selected($filters['sort'] === 'price_desc')>{{ __("Price: high to low") }}</option>
                    <option value="battery" @selected($filters['sort'] === 'battery')>{{ __("Battery health") }}</option>
                    <option value="newest" @selected($filters['sort'] === 'newest')>{{ __("Newest") }}</option>
                </select>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3 [&>article]:[content-visibility:auto] [&>article]:[contain-intrinsic-size:auto_28rem]">
            @forelse ($products as $product)
                <x-product-card :product="$product" />
            @empty
                <div class="col-span-full card-pad text-center text-sm text-slate-600">
                    No laptops match these filters. <button type="button" onclick="location.assign(@js(route('laptops.index')))" class="link">{{ __("Clear filters") }}</button>
                </div>
            @endforelse
        </div>

        <div class="mt-6">{{ $products->links() }}</div>
    </div>
</div>
<script>
    (() => {
        let timer;
        function apply(control) {
            const url = new URL(@js(route('laptops.index')));
            Object.entries(@js($filters)).forEach(([name, value]) => {
                if (value) url.searchParams.set(name, value === true ? '1' : value);
            });
            const key = control.dataset.filter;
            const value = control.type === 'checkbox' ? (control.checked ? '1' : '') : control.value;
            if (value) url.searchParams.set(key, value);
            else url.searchParams.delete(key);
            url.searchParams.delete('page');
            location.assign(url);
        }
        document.querySelectorAll('[data-filter]').forEach(control => {
            if (control.type === 'search') {
                control.addEventListener('input', () => {
                    clearTimeout(timer);
                    timer = setTimeout(() => apply(control), 350);
                });
            } else {
                control.addEventListener('change', () => apply(control));
            }
        });
    })();
</script>
