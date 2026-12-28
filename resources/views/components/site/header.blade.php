@php
    $navCategories = cache()->remember('nav.categories.'.(int) feature_enabled('mobile_repair'), 3600, fn () => \App\Models\DeviceCategory::repairable()->get());
    $navBrands = cache()->remember('nav.brands', 3600, fn () => \App\Models\Brand::active()->take(8)->get());
    $cartCount = feature_enabled('shop') && \Illuminate\Support\Facades\Auth::check()
        ? \App\Models\Cart::where('user_id', auth()->id())->withCount('items')->first()?->items_count ?? 0
        : 0;
@endphp
<header class="sticky top-0 z-30 border-b border-slate-200 bg-white/95 backdrop-blur">
    <div class="container-page flex items-center justify-between gap-4 py-3">
        <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2" aria-label="{{ __(':brand home', ['brand' => brand('name')]) }}">
            @if (brand('name') === 'Mydeviceservice.com')
                <img src="{{ asset('images/logo.svg') }}" alt="{{ brand('name') }}" class="h-9 w-auto" width="180" height="36">
            @else
                <span class="block max-w-48 break-words font-bold">{{ brand('name') }}</span>
            @endif
        </a>

        <nav class="hidden items-center gap-1 lg:flex" aria-label="{{ __('Main') }}">
            @if (feature_enabled('repairs'))
                <a href="{{ route('repair.index') }}" class="rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-brand-50 hover:text-brand-800">{{ __('Repair') }}</a>
            @endif
            @if (feature_enabled('amc') || feature_enabled('scrap'))
                <a href="{{ route('business') }}" class="rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-brand-50 hover:text-brand-800">{{ feature_enabled('amc') ? __('Business & AMC') : __('Business') }}</a>
            @endif
            @if (feature_enabled('shop'))
                <a href="{{ route('laptops.index') }}" class="rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-brand-50 hover:text-brand-800">{{ __('Buy Laptops') }}</a>
            @endif
            @if (feature_enabled('buyback'))
                <a href="{{ route('sell.index') }}" class="rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-brand-50 hover:text-brand-800">{{ __('Sell Device') }}</a>
            @endif
            @if (feature_enabled('scrap'))
                <a href="{{ route('scrap.rates') }}" class="rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-brand-50 hover:text-brand-800">{{ __('Scrap Rates') }}</a>
            @endif
            <a href="{{ route('blog.index') }}" class="rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-brand-50 hover:text-brand-800">{{ __('Blog') }}</a>
        </nav>

        <div class="flex items-center gap-2">
            @if (feature_enabled('shop'))
                <form method="GET" action="{{ route('laptops.index') }}" role="search" class="hidden xl:block">
                    <label for="header-search" class="sr-only">{{ __('Search laptops') }}</label>
                    <input
                        id="header-search"
                        type="search"
                        name="q"
                        value="{{ request()->routeIs('laptops.index') ? request('q') : '' }}"
                        placeholder="{{ __('Search laptops') }}"
                        class="w-44 rounded-lg border border-slate-300 px-3 py-1.5 text-sm focus:border-brand-500 focus:outline-none"
                    >
                </form>
            @endif
            <a href="{{ route('track.form') }}" class="hidden rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:text-brand-700 sm:block">{{ __('Track') }}</a>
            @if (feature_enabled('shop'))
                <a href="{{ route('cart.index') }}" class="relative rounded-lg p-2 text-slate-700 hover:bg-slate-100">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-6 w-6" aria-hidden="true"><path d="M3 4h2l2.4 11.2a2 2 0 0 0 2 1.6h7.8a2 2 0 0 0 2-1.6L21 8H6"/><circle cx="10" cy="20" r="1.4"/><circle cx="18" cy="20" r="1.4"/></svg>
                    <span class="sr-only">{{ __('Cart') }}</span>
                    @if ($cartCount)
                        <span aria-hidden="true" class="absolute -right-0.5 -top-0.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-accent-500 px-1 text-[10px] font-bold text-slate-900">{{ $cartCount }}</span>
                    @endif
                </a>
            @endif
            @auth
                <a href="{{ route('account.dashboard') }}" class="btn-outline btn-sm hidden sm:inline-flex">{{ __('My account') }}</a>
            @else
                <a href="{{ route('login') }}" class="btn-primary btn-sm hidden sm:inline-flex">{{ __('Login') }}</a>
            @endauth
            <button type="button" id="nav-toggle" class="rounded-lg p-2 text-slate-700 lg:hidden" aria-label="{{ __('Toggle menu') }}" aria-controls="mobile-nav" aria-expanded="false">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-6 w-6" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
        </div>
    </div>

    <div id="mobile-nav" class="hidden lg:hidden">
        <div class="container-page grid gap-1 border-t border-slate-200 py-3">
            @if (feature_enabled('repairs'))
                <a href="{{ route('repair.index') }}" class="rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">{{ __('Repair') }}</a>
            @endif
            @if (feature_enabled('amc') || feature_enabled('scrap'))
                <a href="{{ route('business') }}" class="rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">{{ feature_enabled('amc') ? __('Business / AMC') : __('Business') }}</a>
            @endif
            @if (feature_enabled('shop'))
                <a href="{{ route('laptops.index') }}" class="rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">{{ __('Buy Laptops') }}</a>
            @endif
            @if (feature_enabled('buyback'))
                <a href="{{ route('sell.index') }}" class="rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">{{ __('Sell Device') }}</a>
            @endif
            @if (feature_enabled('scrap'))
                <a href="{{ route('scrap.rates') }}" class="rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">{{ __('Scrap Rates') }}</a>
                <a href="{{ route('ewaste.index') }}" class="rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">{{ __('E-waste Pickup') }}</a>
            @endif
            <a href="{{ route('track.form') }}" class="rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">{{ __('Track booking') }}</a>
            <a href="{{ route('blog.index') }}" class="rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">{{ __('Blog') }}</a>
            @if (feature_enabled('shop'))
                <form method="GET" action="{{ route('laptops.index') }}" role="search" class="mt-2">
                    <label for="mobile-search" class="sr-only">{{ __('Search laptops') }}</label>
                    <input id="mobile-search" type="search" name="q" placeholder="{{ __('Search laptops') }}" class="input">
                </form>
            @endif
            <div class="mt-2 grid grid-cols-2 gap-2">
                @if (feature_enabled('repairs'))
                    <a href="{{ route('repair.book') }}" class="btn-primary">{{ __('Book repair') }}</a>
                @endif
                @auth
                    <a href="{{ route('account.dashboard') }}" class="btn-outline">{{ __('My account') }}</a>
                @else
                    <a href="{{ route('login') }}" class="btn-outline">{{ __('Login') }}</a>
                @endauth
            </div>
                </div>
    </div>

    <script>
        (function () {
            var toggle = document.getElementById('nav-toggle');
            var nav = document.getElementById('mobile-nav');
            if (!toggle || !nav) return;

            toggle.addEventListener('click', function () {
                var open = nav.classList.toggle('hidden');
                toggle.setAttribute('aria-expanded', String(!open));
            });
        })();
    </script>
</header>
