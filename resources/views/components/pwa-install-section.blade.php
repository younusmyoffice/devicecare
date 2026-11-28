@props(['compact' => false])

{{-- Public "install our app" block. Works on Android/Chrome (native prompt),
     iOS Safari (manual instructions) and hides itself when already installed. --}}
<div
    id="pwa-install-section"
    {{ $attributes->merge(['class' => 'rounded-3xl border border-brand-100 bg-brand-50']) }}
>
    <div class="{{ $compact ? 'p-5' : 'p-6 sm:p-8' }} flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-start gap-3">
            <img src="/icons/icon-192.png" alt="" class="h-12 w-12 shrink-0 rounded-2xl" width="48" height="48">
            <div>
                <h2 class="{{ $compact ? 'text-base' : 'text-xl' }} font-bold text-brand-900">{{ __('Install our app') }}</h2>
                <p class="mt-1 text-sm text-slate-700">
                    {{ __('Book repairs, track orders and get pickup reminders straight from your home screen — no app store needed.') }}
                </p>
            </div>
        </div>

        <div class="flex flex-col gap-2 sm:items-end">
            <button
                type="button"
                id="pwa-install-section-action"
                class="btn-primary hidden whitespace-nowrap"
            >{{ __('Install app') }}</button>
            <p id="pwa-install-section-ios" class="hidden text-xs text-slate-600 sm:block">
                {{ __('On iPhone/iPad: tap Share, then “Add to Home Screen”.') }}
            </p>
            <p id="pwa-install-section-fallback" class="text-xs text-slate-500">
                {{ __('Open this site in Chrome or Edge, then choose “Install app” from the browser menu.') }}
            </p>
        </div>
    </div>
</div>

<script>
    (function () {
        var section = document.getElementById('pwa-install-section');
        if (!section) return;

        var standalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
        if (standalone) {
            section.remove();
            return;
        }

        var action = document.getElementById('pwa-install-section-action');
        var iosHint = document.getElementById('pwa-install-section-ios');
        var fallback = document.getElementById('pwa-install-section-fallback');
        var deferred = null;

        if (/iPad|iPhone|iPod/.test(window.navigator.userAgent)) {
            iosHint.classList.remove('hidden');
            fallback.remove();
        }

        window.addEventListener('beforeinstallprompt', function (event) {
            event.preventDefault();
            deferred = event;
            action.classList.remove('hidden');
            fallback?.remove();
        });

        window.addEventListener('appinstalled', function () {
            section.remove();
        });

        action.addEventListener('click', function () {
            if (!deferred) return;
            deferred.prompt();
            deferred.userChoice.then(function (choice) {
                if (choice.outcome === 'accepted') section.remove();
                deferred = null;
            });
        });
    })();
</script>
