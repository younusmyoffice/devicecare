<x-layouts.site title="My wishlist" noindex>
    <div class="container-page grid gap-6 py-8 lg:grid-cols-[240px_1fr]">
        <x-site.account-nav />
        <div>
            <h1 class="text-2xl font-bold">{{ __("My wishlist") }}</h1>
            @if ($products->isEmpty())
                <p class="card-pad mt-4 text-sm text-slate-600">{{ __("Nothing saved yet.") }} <a href="{{ route('laptops.index') }}" class="font-semibold text-brand-700">{{ __("Browse laptops \u2192") }}</a></p>
            @else
                <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($products as $product)
                        <x-product-card :product="$product" />
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-layouts.site>
