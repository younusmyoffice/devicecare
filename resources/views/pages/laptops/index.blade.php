<x-layouts.site title="Buy refurbished & second-hand laptops" description="Tested refurbished laptops with 6-month warranty, GST invoice and free delivery. Filter by brand, budget and condition.">
    <section class="border-b border-slate-200 bg-slate-50 py-8">
        <div class="container-page">
            <h1 class="text-3xl font-bold">Refurbished & second-hand laptops</h1>
            <p class="mt-2 max-w-2xl text-sm text-slate-600">Every laptop is cleaned, tested on 40+ checkpoints and graded honestly. 6-month warranty, GST invoice and 7-day replacement.</p>
            <div class="mt-4 flex flex-wrap gap-2 text-xs">
                <a href="{{ route('laptops.refurbished') }}" class="rounded-full bg-white px-3 py-1.5 font-medium ring-1 ring-slate-200 hover:ring-brand-500">{{ __("Refurbished") }}</a>
                <a href="{{ route('laptops.second-hand') }}" class="rounded-full bg-white px-3 py-1.5 font-medium ring-1 ring-slate-200 hover:ring-brand-500">{{ __("Second hand") }}</a>
                <a href="{{ route('laptops.under-price', 25000) }}" class="rounded-full bg-white px-3 py-1.5 font-medium ring-1 ring-slate-200 hover:ring-brand-500">{{ __("Under \u20b925,000") }}</a>
                <a href="{{ route('laptops.under-price', 40000) }}" class="rounded-full bg-white px-3 py-1.5 font-medium ring-1 ring-slate-200 hover:ring-brand-500">{{ __("Under \u20b940,000") }}</a>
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
