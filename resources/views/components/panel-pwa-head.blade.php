@props(['panel'])

@php
    $manifestUrl = route('pwa.staff-manifest', $panel);
    $themeColor = $panel === 'agent' ? '#F59E0B' : brand('primary_color', '#0F766E');
@endphp

<link rel="manifest" href="{{ $manifestUrl }}">
<meta name="theme-color" content="{{ $themeColor }}">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="{{ brand('name') }} {{ ucfirst($panel) }}">
<link rel="apple-touch-icon" href="/icons/icon-192.png">
<script>
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register('/sw-panel.js', { scope: '/{{ $panel }}/' }).catch(function () {});
        });
    }
</script>
