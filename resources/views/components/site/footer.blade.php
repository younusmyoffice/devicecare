@php
    $footerCities = cache()->remember('nav.cities', 3600, fn () => \App\Models\City::active()->get());
    $footerCategories = cache()->remember('nav.categories', 3600, fn () => \App\Models\DeviceCategory::active()->get());
@endphp
<footer class="mt-10 bg-slate-900 text-slate-300">
    <div class="container-page grid gap-8 py-12 sm:grid-cols-2 lg:grid-cols-4">
        <div>
            <img src="{{ asset('images/logo.svg') }}" alt="{{ config('brand.name') }}" class="mb-4 h-9 w-auto brightness-0 invert" width="180" height="36">
            <p class="text-sm leading-relaxed text-slate-400">
                {{ __('Doorstep laptop, MacBook, mobile and tablet repair. Refurbished laptops with warranty, instant buyback and authorised e-waste recycling across India.') }}
            </p>
            <p class="mt-4 text-sm text-slate-400">GSTIN: {{ config('brand.gstin') }}</p>
            <p class="text-sm text-slate-400">{{ config('brand.address') }}</p>
        </div>
        <div>
            <h3 class="mb-3 text-sm font-semibold uppercase tracking-wide text-white">{{ __('Services') }}</h3>
            <ul class="space-y-2 text-sm">
                @foreach ($footerCategories as $category)
                    <li><a href="{{ route('repair.category', $category) }}" class="hover:text-white">{{ $category->name }} repair</a></li>
                @endforeach
                <li><a href="{{ route('laptops.index') }}" class="hover:text-white">{{ __('Refurbished laptops') }}</a></li>
                <li><a href="{{ route('sell.index') }}" class="hover:text-white">{{ __('Sell old device') }}</a></li>
                <li><a href="{{ route('scrap.rates') }}" class="hover:text-white">{{ __('Scrap rates') }}</a></li>
                <li><a href="{{ route('business') }}" class="hover:text-white">{{ __('AMC & business') }}</a></li>
            </ul>
        </div>
        <div>
            <h3 class="mb-3 text-sm font-semibold uppercase tracking-wide text-white">{{ __('Company') }}</h3>
            <ul class="space-y-2 text-sm">
                <li><a href="{{ route('about') }}" class="hover:text-white">{{ __('About us') }}</a></li>
                <li><a href="{{ route('contact') }}" class="hover:text-white">{{ __('Contact') }}</a></li>
                <li><a href="{{ route('faq') }}" class="hover:text-white">{{ __('FAQ') }}</a></li>
                <li><a href="{{ route('reviews') }}" class="hover:text-white">{{ __('Reviews') }}</a></li>
                <li><a href="{{ route('partner') }}" class="hover:text-white">{{ __('Become a partner') }}</a></li>
                <li><a href="{{ route('blog.index') }}" class="hover:text-white">{{ __("Blog") }}</a></li>
            </ul>
            <h3 class="mb-3 mt-6 text-sm font-semibold uppercase tracking-wide text-white">{{ __('Policies') }}</h3>
            <ul class="space-y-2 text-sm">
                @foreach (['terms' => __('Terms'), 'privacy' => __('Privacy'), 'refund-return-policy' => __('Returns'), 'warranty-policy' => __('Warranty'), 'shipping-policy' => __('Shipping'), 'cancellation-policy' => __('Cancellation')] as $slug => $label)
                    <li><a href="{{ route('pages.show', $slug) }}" class="hover:text-white">{{ $label }}</a></li>
                @endforeach
            </ul>
        </div>
        <div>
            <h3 class="mb-3 text-sm font-semibold uppercase tracking-wide text-white">{{ __('Cities we serve') }}</h3>
            <ul class="grid grid-cols-2 gap-2 text-sm">
                @foreach ($footerCities as $city)
                    <li><a href="{{ route('locations.city', $city) }}" class="hover:text-white">{{ $city->name }}</a></li>
                @endforeach
            </ul>
            <div class="mt-6 rounded-xl bg-slate-800 p-4">
                <p class="text-sm font-semibold text-white">{{ __('Need help now?') }}</p>
                <a href="{{ tel_link() }}" class="mt-1 block text-lg font-bold text-accent-400">{{ config('brand.phone') }}</a>
                <a href="mailto:{{ config('brand.email') }}" class="text-sm text-slate-400 hover:text-white">{{ config('brand.email') }}</a>
            </div>
        </div>
    </div>
    <div class="border-t border-slate-800">
        <div class="container-page flex flex-col items-center justify-between gap-2 py-5 text-xs text-slate-500 sm:flex-row">
            <p>© {{ date('Y') }} {{ config('brand.name') }}. All rights reserved.</p>
            <p>{{ __("Payments secured by Razorpay \u00b7 UPI \u00b7 Cards \u00b7 Netbanking \u00b7 COD") }}</p>
        </div>
    </div>
</footer>
