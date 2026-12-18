<div
    id="pwa-install"
    class="mx-3 hidden max-w-md sm:mx-auto lg:fixed lg:inset-x-3 lg:bottom-3 lg:z-40 rounded-2xl border border-slate-200 bg-white p-3 shadow-xl"
    role="dialog"
    aria-label="{{ __('Install the app') }}"
>
    <div class="flex items-center gap-3">
        <img src="/icons/icon-192.png" alt="" class="h-10 w-10 rounded-xl" width="40" height="40">
        <div class="min-w-0 flex-1">
            <p class="text-sm font-semibold">{{ __('Add :brand to your home screen', ['brand' => brand('name')]) }}</p>
            <p class="text-xs text-slate-500">{{ __('Faster bookings and order tracking, even on a slow connection.') }}</p>
        </div>
        <button type="button" id="pwa-install-action" class="btn-primary btn-sm hidden">{{ __('Install') }}</button>
        <button type="button" id="pwa-install-dismiss" class="text-slate-400 hover:text-slate-600" aria-label="{{ __('Dismiss') }}">✕</button>
    </div>

    <div id="pwa-install-ios" class="mt-3 hidden rounded-xl bg-slate-50 p-3 text-xs text-slate-700">
        <p class="font-semibold">{{ __('To install on iPhone or iPad:') }}</p>
        <ol class="mt-1 list-decimal space-y-0.5 pl-4">
            <li>{{ __('Tap the Share button in Safari.') }}</li>
            <li>{{ __('Choose “Add to Home Screen”, then tap Add.') }}</li>
        </ol>
    </div>
</div>

<script>
    (function () {
        var banner = document.getElementById('pwa-install');
        if (!banner) return;

        // The homepage and dashboard already have install instructions.
        if (document.getElementById('pwa-install-section')) {
            banner.remove();
            return;
        }

        var standalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
        if (standalone || localStorage.getItem('pwa_prompt_dismissed') === '1') return;

        var deferred = null;
        var ios = /iPad|iPhone|iPod/.test(navigator.userAgent);

        window.addEventListener('beforeinstallprompt', function (event) {
            event.preventDefault();
            deferred = event;
            document.getElementById('pwa-install-action').classList.remove('hidden');
            banner.classList.remove('hidden');
        });

        if (ios) {
            window.setTimeout(function () {
                document.getElementById('pwa-install-ios').classList.remove('hidden');
                banner.classList.remove('hidden');
            }, 4000);
        }

        document.getElementById('pwa-install-action').addEventListener('click', function () {
            if (!deferred) return;
            deferred.prompt();
            deferred.userChoice.then(function () {
                deferred = null;
                banner.remove();
            });
        });

        document.getElementById('pwa-install-dismiss').addEventListener('click', function () {
            localStorage.setItem('pwa_prompt_dismissed', '1');
            banner.remove();
        });
    })();
</script>
