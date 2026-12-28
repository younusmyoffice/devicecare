@php
    $footerCities = cache()->remember('nav.cities.'.(int) repair_only(), 3600, fn () => \App\Models\City::visible()->get());
    $footerCategories = feature_enabled('repairs')
        ? cache()->remember('nav.categories.'.(int) feature_enabled('mobile_repair'), 3600, fn () => \App\Models\DeviceCategory::repairable()->get())
        : collect();
@endphp
<footer class="mt-10 bg-slate-900 text-slate-300">
    <div class="container-page grid gap-8 py-12 sm:grid-cols-2 lg:grid-cols-4">
        <div>
            @if (brand('name') === 'Mydeviceservice.com')
                <img src="{{ asset('images/logo.svg') }}" alt="{{ brand('name') }}" class="mb-4 h-9 w-auto rounded bg-white px-2" width="180" height="36">
            @else
                <span class="block max-w-48 break-words font-bold">{{ brand('name') }}</span>
            @endif
            <p class="text-sm leading-relaxed text-slate-400">
                {{ feature_enabled('amc') ? __('Repair for :devices by :modes, plus AMC and preventive maintenance for businesses.', ['devices' => repair_devices_label(), 'modes' => repair_service_modes_label()]) : __('Repair for :devices by :modes, with upfront starting prices and a written warranty.', ['devices' => repair_devices_label(), 'modes' => repair_service_modes_label()]) }}
            </p>
            <p class="mt-4 text-sm text-slate-400">{{ brand('address') }}</p>
            <p class="mt-1 text-sm text-slate-400">{{ shop_hours() }} · {{ __('Closed on Sunday') }}</p>
        </div>
        <div>
            <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-white">{{ __('Services') }}</h2>
            <ul class="space-y-2 text-sm">
                @if (feature_enabled('repairs'))
                    @foreach ($footerCategories as $category)
                        <li><a href="{{ route('repair.category', $category) }}" class="hover:text-white">{{ $category->name }} repair</a></li>
                    @endforeach
                @endif
                @if (feature_enabled('amc') || feature_enabled('scrap'))
                    <li><a href="{{ route('business') }}" class="hover:text-white">{{ feature_enabled('amc') ? __('AMC & business') : __('Business recycling') }}</a></li>
                @endif
                @if (feature_enabled('shop'))
                    <li><a href="{{ route('laptops.index') }}" class="hover:text-white">{{ __('Refurbished laptops') }}</a></li>
                @endif
                @if (feature_enabled('buyback'))
                    <li><a href="{{ route('sell.index') }}" class="hover:text-white">{{ __('Sell old device') }}</a></li>
                @endif
                @if (feature_enabled('scrap'))
                    <li><a href="{{ route('scrap.rates') }}" class="hover:text-white">{{ __('Scrap rates') }}</a></li>
                @endif
            </ul>
        </div>
        <div>
            <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-white">{{ __('Company') }}</h2>
            <ul class="space-y-2 text-sm">
                <li><a href="{{ route('about') }}" class="hover:text-white">{{ __('About us') }}</a></li>
                <li><a href="{{ route('contact') }}" class="hover:text-white">{{ __('Contact') }}</a></li>
                <li><a href="{{ route('faq') }}" class="hover:text-white">{{ __('FAQ') }}</a></li>
                <li><a href="{{ route('reviews') }}" class="hover:text-white">{{ __('Reviews') }}</a></li>
                <li><a href="{{ route('partner') }}" class="hover:text-white">{{ __('Become a partner') }}</a></li>
                <li><a href="{{ route('blog.index') }}" class="hover:text-white">{{ __("Blog") }}</a></li>
            </ul>
            <h2 class="mb-3 mt-6 text-sm font-semibold uppercase tracking-wide text-white">{{ __('Policies') }}</h2>
            <ul class="space-y-2 text-sm">
                @foreach (['terms' => __('Terms'), 'privacy-policy' => __('Privacy'), 'refund-policy' => __('Refunds'), 'warranty' => __('Warranty'), 'shipping-policy' => __('Service delivery'), 'cancellation-policy' => __('Cancellation')] as $slug => $label)
                    <li><a href="{{ route('pages.show', $slug) }}" class="hover:text-white">{{ $label }}</a></li>
                @endforeach
                <li><a href="{{ route('grievance') }}" class="hover:text-white">{{ __('Grievance') }}</a></li>
                <li><a href="{{ route('privacy.request') }}" class="hover:text-white">{{ __('Privacy request') }}</a></li>
            </ul>
        </div>
        <div>
            <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-white">{{ __('Cities we serve') }}</h2>
            <ul class="grid grid-cols-2 gap-2 text-sm">
                @foreach ($footerCities as $city)
                    <li><a href="{{ route('locations.city', $city) }}" class="hover:text-white">{{ $city->name }}</a></li>
                @endforeach
            </ul>
            <div class="mt-6 rounded-xl bg-slate-800 p-4">
                <p class="text-sm font-semibold text-white">{{ __('Need help now?') }}</p>
                <a href="{{ tel_link() }}" class="mt-1 block text-lg font-bold text-accent-400">{{ brand('phone') }}</a>
                <a href="mailto:{{ brand('email') }}" class="text-sm text-slate-400 hover:text-white">{{ brand('email') }}</a>
            </div>
        </div>
    </div>
    <div class="border-t border-slate-800">
        <div class="container-page flex flex-col items-center justify-between gap-2 pt-5 pb-24 text-xs text-slate-400 lg:py-5 sm:flex-row">
            <p>© {{ date('Y') }} {{ brand('name') }}. All rights reserved.</p>
            <p class="flex flex-wrap items-center justify-center gap-3">
                <button type="button" class="underline hover:text-white" data-cookie-settings>{{ __('Cookie settings') }}</button>
                <span>{{ __("Payments secured by Cashfree · UPI · Cards · Netbanking") }}</span>
            </p>
        </div>
    </div>
</footer>
