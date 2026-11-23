<div
    x-data="{ available: false, reloading: false }"
    x-on:app-update-available.window="available = true"
    x-show="available"
    x-cloak
    class="fixed inset-x-3 top-3 z-50 mx-auto flex max-w-md items-center gap-3 rounded-2xl bg-brand-900 p-3 text-white shadow-xl"
    role="status"
    aria-live="polite"
>
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5 shrink-0" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992V4.356M8.977 14.652H3.985v4.992M3.985 9.348a8.25 8.25 0 0 1 13.826-3.51l3.204 3.51M20.015 14.652a8.25 8.25 0 0 1-13.826 3.51l-3.204-3.51"/>
    </svg>
    <p class="min-w-0 flex-1 text-sm font-medium">{{ __('A new version of the app is ready.') }}</p>
    <button
        type="button"
        class="btn bg-white px-3 py-1.5 text-xs font-semibold text-brand-900 hover:bg-slate-100"
        x-on:click="reloading = true; window.location.reload()"
        x-bind:disabled="reloading"
    >{{ __('Refresh') }}</button>
</div>
