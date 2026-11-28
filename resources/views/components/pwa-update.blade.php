<div
    id="app-update"
    class="fixed inset-x-3 top-3 z-50 mx-auto hidden max-w-md items-center gap-3 rounded-2xl bg-brand-900 p-3 text-white shadow-xl"
    role="status"
    aria-live="polite"
>
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5 shrink-0" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992V4.356M8.977 14.652H3.985v4.992M3.985 9.348a8.25 8.25 0 0 1 13.826-3.51l3.204 3.51M20.015 14.652a8.25 8.25 0 0 1-13.826 3.51l-3.204-3.51"/>
    </svg>
    <p class="min-w-0 flex-1 text-sm font-medium">{{ __('A new version of the app is ready.') }}</p>
    <button
        type="button"
        id="app-update-refresh"
        class="btn bg-white px-3 py-1.5 text-xs font-semibold text-brand-900 hover:bg-slate-100"
    >{{ __('Refresh') }}</button>
</div>

<script>
    (function () {
        var banner = document.getElementById('app-update');
        if (!banner) return;

        window.addEventListener('app-update-available', function () {
            banner.classList.remove('hidden');
            banner.classList.add('flex');
        });

        document.getElementById('app-update-refresh').addEventListener('click', function () {
            this.disabled = true;
            window.location.reload();
        });
    })();
</script>
