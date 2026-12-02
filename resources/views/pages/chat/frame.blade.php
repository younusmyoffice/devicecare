<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __('DeviceCare support') }}</title>
    @vite('resources/css/app.css')
    @livewireStyles
</head>
<body><main class="p-4"><livewire:chat.widget /></main>@livewireScripts
<script>
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && window.frameElement) {
            window.frameElement.closest('dialog')?.close();
        }
    });
</script>
</body>
</html>
