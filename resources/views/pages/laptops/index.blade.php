<x-layouts.site :title="$seo['title']" :description="$seo['description']">
    <section class="border-b border-slate-200 bg-slate-50 py-8">
        <div class="container-page">
            <h1 class="text-3xl font-bold">{{ $seo['heading'] }}</h1>
            <p class="mt-2 max-w-2xl text-sm text-slate-600">Compare specifications and prices. Check each listing for availability, condition and warranty. Catalog previews show reference prices and cannot be purchased until verified.</p>
            <div class="mt-4 flex flex-wrap gap-2 text-xs">
                <a href="{{ route('laptops.refurbished') }}" class="rounded-full bg-white px-3 py-1.5 font-medium ring-1 ring-slate-200 hover:ring-brand-500">{{ __("Refurbished") }}</a>
                <a href="{{ route('laptops.second-hand') }}" class="rounded-full bg-white px-3 py-1.5 font-medium ring-1 ring-slate-200 hover:ring-brand-500">{{ __("Second hand") }}</a>
                <a href="{{ route('laptops.under-price', 25000) }}" class="rounded-full bg-white px-3 py-1.5 font-medium ring-1 ring-slate-200 hover:ring-brand-500">{{ __("Under ₹25,000") }}</a>
                <a href="{{ route('laptops.under-price', 40000) }}" class="rounded-full bg-white px-3 py-1.5 font-medium ring-1 ring-slate-200 hover:ring-brand-500">{{ __("Under ₹40,000") }}</a>
                <a href="{{ route('compare') }}" class="rounded-full bg-white px-3 py-1.5 font-medium ring-1 ring-slate-200 hover:ring-brand-500">{{ __("Compare") }}</a>
            </div>
        </div>
    </section>
    <livewire:shop.product-browser
        :preset-condition="$presetCondition"
        :preset-brand="$presetBrand"
        :preset-max-price="$presetMaxPrice"
        :brands="$brands" />
</x-layouts.site>
