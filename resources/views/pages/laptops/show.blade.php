<x-layouts.site :title="$product->title" :description="$product->seo_description ?? Str::limit($product->description, 155)" :schema="[
    '@context' => 'https://schema.org',
    '@type' => 'Product',
    'name' => $product->title,
    'sku' => $product->sku,
    'brand' => ['@type' => 'Brand', 'name' => $product->brand?->name],
    'description' => Str::limit(strip_tags((string) $product->description), 300),
    'itemCondition' => 'https://schema.org/RefurbishedCondition',
    'offers' => [
        '@type' => 'Offer',
        'priceCurrency' => 'INR',
        'price' => number_format($product->price / 100, 2, '.', ''),
        'availability' => $product->stock_qty > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
        'url' => url()->current(),
    ],
]">
    <div class="container-page py-8">
        <nav class="text-xs text-slate-500"><a href="{{ route('laptops.index') }}" class="hover:underline">{{ __("Laptops") }}</a> / @if ($product->brand)<a href="{{ route('laptops.brand', $product->brand) }}" class="hover:underline">{{ $product->brand->name }}</a> /@endif <span>{{ $product->title }}</span></nav>

        <div class="mt-4 grid gap-8 lg:grid-cols-2">
            <div>
                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-slate-100">
                    @if ($product->primaryPhoto())
                        <img src="{{ asset('storage/'.$product->primaryPhoto()) }}" alt="{{ $product->photoAlt($product->primaryPhoto()) }}" loading="eager" decoding="async" width="800" height="600" class="aspect-[4/3] w-full object-cover">
                    @else
                        <div class="flex aspect-[4/3] items-center justify-center text-sm font-semibold text-brand-800">Photo unavailable · {{ $product->brand?->name }}</div>
                    @endif
                </div>
                @if (count($product->photos ?? []) > 1)
                    <div class="mt-3 grid grid-cols-4 gap-2">
                        @foreach (array_slice($product->photos, 1, 4) as $photo)
                            <img src="{{ asset('storage/'.$photo) }}" alt="{{ $product->photoAlt($photo, $loop->index + 1) }}" loading="lazy" decoding="async" width="200" height="200" class="aspect-square w-full rounded-lg object-cover ring-1 ring-slate-200">
                        @endforeach
                    </div>
                @endif
            </div>

            <div>
                <div class="flex flex-wrap gap-2 text-[11px] font-semibold uppercase tracking-wide">
                    <span class="rounded-full bg-brand-50 px-2.5 py-1 text-brand-800">{{ $product->condition_type?->label() }}</span>
                    @if ($product->grade)
                        <span class="rounded-full bg-accent-50 px-2.5 py-1 text-accent-700">{{ $product->isSourcePreview() ? 'Catalog preview' : 'Grade '.$product->grade->value }}</span>
                    @endif
                    @if ($product->warranty_months)
                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-slate-600">{{ $product->warranty_months }}-month warranty</span>
                    @endif
                </div>

                <h1 class="mt-3 text-2xl font-bold sm:text-3xl">{{ $product->title }}</h1>
                <div class="mt-2 flex items-baseline gap-3">
                    <span class="text-3xl font-extrabold">{{ money($product->price) }}</span>
                    @if ($product->mrp > $product->price)
                        <span class="text-sm text-slate-500 line-through">{{ money($product->mrp) }}</span>
                        <span class="text-sm font-semibold text-emerald-700">{{ $product->discountPercent() }}% off</span>
                    @endif
                </div>
                @if ($product->isSourcePreview())
                    <p class="mt-2 text-sm text-amber-800">Catalog preview · Reference price only. DeviceCare stock, condition and warranty are unconfirmed. Source photos do not show an inspected DeviceCare unit.</p>
                @else
                <p class="mt-1 text-xs text-slate-500">{{ gst_registered() ? 'Inclusive of GST · ' : '' }}{{ $deliveryEstimate['estimate'] ?? 'Delivery in 2–4 days' }}</p>
                @endif

                <dl class="mt-5 grid grid-cols-2 gap-x-4 gap-y-2 text-sm">
                    @foreach (['Processor' => $product->cpu, 'RAM' => $product->ram, 'Storage' => trim($product->storage.' '.$product->storage_type), 'Display' => trim($product->screen_size.' '.$product->resolution), 'Graphics' => $product->gpu, 'OS' => $product->os] as $label => $value)
                        @if ($value)
                            <div><dt class="text-xs text-slate-500">{{ $label }}</dt><dd class="font-medium">{{ $value }}</dd></div>
                        @endif
                    @endforeach
                    @if ($product->battery_health)
                        <div><dt class="text-xs text-slate-500">{{ __("Battery health") }}</dt><dd class="font-medium">{{ $product->battery_health }}%</dd></div>
                    @endif
                </dl>

                <div class="mt-6 flex flex-wrap items-center gap-3">
                    @if ($product->inStock())
                        <form method="POST" action="{{ route('cart.add', $product) }}" class="flex items-center gap-2">
                            @csrf
                            <button class="btn-accent">{{ __("Add to cart") }}</button>
                        </form>
                        <a href="{{ route('cart.index') }}" class="btn-outline">{{ __("View cart") }}</a>
                    @else
                        <span class="rounded-lg bg-slate-100 px-4 py-2.5 text-sm font-semibold text-slate-500">{{ $product->isSourcePreview() ? 'Availability unconfirmed' : __('Out of stock') }}</span>
                    @endif
                    <form method="POST" action="{{ route('wishlist.toggle', $product) }}">@csrf<button class="btn-ghost">{{ __("Save") }}</button></form>
                    <form method="POST" action="{{ route('compare.toggle', $product) }}">@csrf<button class="btn-ghost">{{ __("Compare") }}</button></form>
                </div>
                @if (! $product->isSourcePreview())
                <p class="mt-2 text-xs text-slate-500">{{ $product->stock_qty }} unit(s) available · Ships from Bengaluru</p>

                <div class="mt-6 grid gap-2 text-xs text-slate-600 sm:grid-cols-3">
                    <p class="rounded-lg bg-slate-50 px-3 py-2">{{ __("7-day replacement") }}</p>
                    <p class="rounded-lg bg-slate-50 px-3 py-2">{{ gst_registered() ? __("GST invoice") : __("Invoice") }}</p>
                    <p class="rounded-lg bg-slate-50 px-3 py-2">{{ __("Free delivery") }}</p>
                </div>
                @endif
            </div>
        </div>

        <div class="mt-10 grid gap-8 lg:grid-cols-3">
            <div class="lg:col-span-2">
                <h2 class="text-lg font-bold">{{ __("About this laptop") }}</h2>
                <div class="prose prose-sm mt-3 max-w-none text-slate-700">{!! nl2br(e($product->description)) !!}</div>

                @if (! $product->isSourcePreview() && ! empty($product->condition_report))
                    <h2 class="mt-8 text-lg font-bold">{{ __("Condition report") }}</h2>
                    <dl class="mt-3 grid gap-2 sm:grid-cols-2">
                        @foreach (Arr::except($product->condition_report, ['source_id', 'source_url', 'source_available_quantity', 'checked_on', 'photo_source_url', 'stock_status', 'warranty_status', 'image_note']) as $key => $value)
                            <div class="flex justify-between rounded-lg border border-slate-200 px-3 py-2 text-sm">
                                <dt class="text-slate-600">{{ Str::headline($key) }}</dt>
                                <dd class="font-medium">{{ is_bool($value) ? ($value ? 'Yes' : 'No') : $value }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @endif
            </div>
            <div class="card h-fit p-5">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">{{ __("What's in the box") }}</h2>
                <p class="mt-2 text-sm text-slate-700">{{ $product->accessories ?: ($product->isSourcePreview() ? 'Accessories unconfirmed' : 'Laptop and charger') }}</p>
                <h2 class="mt-4 text-sm font-semibold uppercase tracking-wide text-slate-500">{{ __("Warranty") }}</h2>
                <p class="mt-2 text-sm text-slate-700">@if ($product->isSourcePreview()) Warranty unconfirmed @else {{ $product->warranty_months }} months on hardware, excluding physical and liquid damage. @endif</p>
                <h2 class="mt-4 text-sm font-semibold uppercase tracking-wide text-slate-500">{{ __("Returns") }}</h2>
                <p class="mt-2 text-sm text-slate-700">{{ $product->isSourcePreview() ? 'Return terms unconfirmed' : __('7-day replacement for functional issues. Raise a request from your account.') }}</p>
            </div>
        </div>

        @if ($reviews->isNotEmpty())
            <section class="mt-8"><h2 class="text-lg font-bold">Customer reviews</h2>
                @foreach ($reviews as $review)
                    <article class="mt-3"><strong>{{ $review->rating }}/5 · {{ $review->author_name }}</strong>
                        <p>{{ $review->title }}</p><p>{{ $review->comment }}</p></article>
                @endforeach
            </section>
        @endif
        @if ($canReview)
            <form class="card mt-8 grid gap-3 p-5" method="post" action="{{ route('laptops.reviews.store', $product->slug) }}">
                @csrf
                <h2 class="text-lg font-bold">Review your purchase</h2>
                <label>Rating <select name="rating" required>@foreach(range(5, 1) as $rating)<option value="{{ $rating }}">{{ $rating }}/5</option>@endforeach</select></label>
                <label>Review <textarea name="comment" maxlength="2000">{{ old('comment') }}</textarea></label>
                @error('product')<p role="alert">{{ $message }}</p>@enderror
                <button class="btn-primary">Submit review</button>
            </form>
        @endif
        @if ($similar->isNotEmpty())
            <section class="mt-12">
                <h2 class="text-lg font-bold">{{ __("Similar laptops") }}</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($similar as $item)
                        <x-product-card :product="$item" />
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</x-layouts.site>
