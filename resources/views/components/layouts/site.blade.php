@props([
    'title' => null,
    'description' => null,
    'image' => null,
    'schema' => null,
    'repairServices' => [],
    'noindex' => false,
    'livewire' => null,
])

@php
    $brand = brand('name');
    $noindex = $noindex || config('app.staging_noindex') || request()->routeIs(
        'login', 'track.*', 'account.*', 'factor.*', 'repair.quote.*', 'repair.book', 'cart.index', 'checkout'
    );
    $title ??= request()->routeIs('login') ? __('Sign in') : null;
    $canonical = url()->current();
    if (request()->routeIs('blog.index', 'reviews') && request()->integer('page') > 1) {
        $canonical .= '?page='.request()->integer('page');
    }
    $available = collect([
        'repairs' => 'Repair',
        'shop' => 'Buy',
        'buyback' => 'Sell',
        'scrap' => 'Recycle',
        'amc' => 'Maintain',
    ])->filter(fn (string $label, string $feature) => feature_enabled($feature))->values()->implode('. ');
    $tagline = $available !== '' ? $available.'.' : brand('tagline');
    $metaTitle = $title ? $title.' | '.$brand : $brand.' — '.$tagline;
    $metaDescription = $description ?? (feature_enabled('repairs')
        ? ucfirst(repair_devices_label()).' repair by '.repair_service_modes_label().', with upfront starting prices and a written warranty.'
        : 'Device maintenance and support for homes and businesses across India.');
    $metaImage = $image ?? (setting('brand.og_image') ? asset('storage/'.setting('brand.og_image')) : asset('icons/icon-512.png'));

    // Livewire ships ~160 KB of JavaScript. Only pages that mount a Livewire
    // component need it; everything else stays a plain server-rendered page.
    $needsLivewire = $livewire ?? in_array(request()->route()?->getName(), [
        'cart.index', 'checkout', 'login', 'ewaste.schedule', 'sell.model',
        'repair.book',
    ], true);
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $metaTitle }}</title>
    <meta name="description" content="{{ $metaDescription }}">
    @if ($noindex)
        <meta name="robots" content="noindex, nofollow">
    @else
        <link rel="canonical" href="{{ $canonical }}">
        <meta property="og:type" content="website">
        <meta property="og:site_name" content="{{ $brand }}">
        <meta property="og:title" content="{{ $metaTitle }}">
        <meta property="og:description" content="{{ $metaDescription }}">
        <meta property="og:url" content="{{ $canonical }}">
        <meta property="og:image" content="{{ $metaImage }}">
        <meta name="twitter:card" content="{{ $metaImage === asset('icons/icon-512.png') ? 'summary' : 'summary_large_image' }}">
    @endif

    @if (setting('brand.favicon'))
        <link rel="icon" href="{{ asset('storage/'.setting('brand.favicon')) }}">
    @else
        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @endif
    <link rel="manifest" href="{{ route('pwa.manifest') }}">
    <meta name="theme-color" content="{{ brand('primary_color', '#1D4ED8') }}">

    {{-- Consent gate. Essential cookies always work. Nothing optional may
         load unless the visitor chose "Accept all": add optional tags as
         <script type="text/plain" data-consent="optional"> or call
         window.dcConsent.loadOptionalScript(). --}}
    <script>
        (function () {
            var name = 'cookie_consent';
            var maxAge = 31536000;
            function read() {
                var parts = document.cookie ? document.cookie.split('; ') : [];
                for (var i = 0; i < parts.length; i++) {
                    var pair = parts[i].split('=');
                    if (pair[0] === name) { return decodeURIComponent(pair[1] || ''); }
                }
                return '';
            }
            window.dcConsent = {
                value: read,
                optionalAllowed: function () { return read() === 'all'; },
                set: function (value) {
                    if (value !== 'all' && value !== 'essential') { return; }
                    document.cookie = name + '=' + value + '; path=/; max-age=' + maxAge + '; samesite=lax' + (location.protocol === 'https:' ? '; secure' : '');
                    document.dispatchEvent(new CustomEvent('dc-consent-change', { detail: { value: value } }));
                },
                loadOptionalScript: function (src) {
                    if (!this.optionalAllowed()) { return false; }
                    var script = document.createElement('script');
                    script.src = src;
                    script.async = true;
                    document.head.appendChild(script);
                    return true;
                }
            };
        })();
    </script>
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="{{ brand('name') }}">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">
    <link rel="preload" href="{{ asset('fonts/inter-latin-variable.woff2') }}" as="font" type="font/woff2" crossorigin>

    @if (request()->routeIs('home', 'laptops.index', 'repair.book', 'scrap.rates'))
        @vite('resources/css/app.css')
    @else
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
    @if ($needsLivewire)
        @livewireStyles
    @endif
    @stack('head')

    @php
        $address = (string) brand('address');
        $localAddress = preg_match('/^(.+),\s*(?:Bengaluru|Bangalore)(?:,\s*Karnataka)?\s*(?:[–-]\s*)?(\d{6})$/iu', $address, $parts);
        $businessSchema = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'LocalBusiness',
            '@id' => url('/').'#business',
            'name' => $brand,
            'url' => url('/'),
            'logo' => asset('icons/icon-512.png'),
            'image' => setting('brand.og_image') ? asset('storage/'.setting('brand.og_image')) : asset('icons/icon-512.png'),
            'areaServed' => $localAddress ? 'Bengaluru' : null,
            'telephone' => brand('phone'),
            'email' => brand('email'),
            'priceRange' => '₹₹',
            'openingHoursSpecification' => [[
                '@type' => 'OpeningHoursSpecification',
                'dayOfWeek' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],
                'opens' => '09:00',
                'closes' => '20:00',
            ]],
            'address' => array_filter([
                '@type' => 'PostalAddress',
                'streetAddress' => $parts[1] ?? $address,
                'addressLocality' => $localAddress ? 'Bengaluru' : null,
                'addressRegion' => $localAddress ? 'Karnataka' : null,
                'postalCode' => $parts[2] ?? null,
                'addressCountry' => 'IN',
            ]),
        ]);
        $websiteSchema = ['@context' => 'https://schema.org', '@type' => 'WebSite', 'url' => url('/'), 'name' => $brand, 'publisher' => ['@id' => url('/').'#business']];
    @endphp
    <script type="application/ld+json">{!! json_encode($businessSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    @if ($schema)
        <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    @endif
    @if (! $noindex && request()->routeIs('home'))
        <script type="application/ld+json">{!! json_encode($websiteSchema, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    @endif
    @if (! $noindex && request()->routeIs('repair.index', 'repair.category', 'repair.brand', 'repair.model'))
        @include('pages.repair.search-schema')
    @endif
    @stack('schema')
</head>
<body class="flex min-h-screen flex-col bg-white">
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-brand-700 focus:px-4 focus:py-2 focus:text-white">Skip to content</a>

    {{-- Fixed overlays are rendered first so they paint with the initial DOM
         instead of waiting behind Livewire's hydration. --}}
    <x-cookie-banner />

    <x-site.topbar />
    <x-site.header />

    <main tabindex="-1" id="main" class="flex-1 pb-20 lg:pb-0">
        {{ $slot }}
    </main>

    <x-pwa-install />
    <x-site.footer />
    <x-site.chat-launcher />
    <x-site.mobile-bar />

    <a href="{{ whatsapp_link('Hi! I need help with my device.') }}"
       target="_blank" rel="noopener"
       aria-label="{{ __('Chat with us on WhatsApp') }}"
       class="fixed bottom-24 right-4 z-40 hidden h-14 w-14 items-center justify-center rounded-full bg-[#25D366] text-white shadow-lg transition hover:scale-105 lg:flex lg:bottom-6">
        <svg viewBox="0 0 24 24" fill="currentColor" class="h-7 w-7" aria-hidden="true"><path d="M12.04 2c-5.46 0-9.9 4.44-9.9 9.9 0 1.75.46 3.45 1.32 4.95L2 22l5.25-1.38a9.9 9.9 0 0 0 4.79 1.22h.01c5.46 0 9.9-4.44 9.9-9.9 0-2.64-1.03-5.13-2.9-7A9.82 9.82 0 0 0 12.04 2zm0 18.15h-.01a8.2 8.2 0 0 1-4.18-1.15l-.3-.18-3.12.82.83-3.04-.2-.31a8.2 8.2 0 0 1-1.26-4.39c0-4.54 3.7-8.24 8.25-8.24 2.2 0 4.27.86 5.82 2.42a8.18 8.18 0 0 1 2.41 5.83c0 4.54-3.7 8.24-8.24 8.24zm4.52-6.16c-.25-.13-1.47-.72-1.69-.8-.23-.09-.39-.13-.56.12-.16.25-.64.8-.79.97-.14.16-.29.18-.54.06-.25-.13-1.05-.39-2-1.23-.74-.66-1.24-1.47-1.38-1.72-.15-.25-.02-.38.11-.51.11-.11.25-.29.37-.43.13-.15.17-.25.25-.42.08-.16.04-.31-.02-.43-.06-.13-.56-1.35-.77-1.85-.2-.48-.41-.42-.56-.43h-.48c-.16 0-.43.06-.66.31-.23.25-.86.84-.86 2.05 0 1.21.88 2.38 1 2.54.13.17 1.73 2.64 4.19 3.7.58.25 1.04.4 1.4.51.59.19 1.12.16 1.55.1.47-.07 1.47-.6 1.68-1.18.21-.58.21-1.08.14-1.18-.06-.11-.22-.17-.47-.29z"/></svg>
    </a>

    @if ($needsLivewire)
        @livewireScripts
    @endif
    <x-pwa-update />

    @stack('scripts')

    @production
        <script>
            if ('serviceWorker' in navigator) {
                window.addEventListener('load', function () {
                    navigator.serviceWorker.register('/sw.js').then(function (registration) {
                        registration.addEventListener('updatefound', function () {
                            const worker = registration.installing;
                            worker?.addEventListener('statechange', function () {
                                if (worker.state === 'installed' && navigator.serviceWorker.controller) {
                                    window.dispatchEvent(new CustomEvent('app-update-available'));
                                }
                            });
                        });
                    });
                });
            }
        </script>
    @endproduction
</body>
</html>
