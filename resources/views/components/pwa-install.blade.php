<div
    x-data="{
        promptEvent: null,
        visible: false,
        dismissed: localStorage.getItem('pwa_prompt_dismissed') === '1',
        get canShow() { return this.promptEvent && !this.dismissed && !this.isStandalone; },
        isStandalone: window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone,
        install() {
            if (!this.promptEvent) return;
            this.promptEvent.prompt();
            this.promptEvent.userChoice.then(() => { this.promptEvent = null; this.visible = false; });
        },
        dismiss() { localStorage.setItem('pwa_prompt_dismissed', '1'); this.dismissed = true; }
    }"
    x-on:beforeinstallprompt.window.prevent="promptEvent = $event; visible = canShow"
    x-show="visible && canShow"
    x-cloak
    class="fixed inset-x-3 bottom-3 z-40 mx-auto flex max-w-md items-center gap-3 rounded-2xl border border-slate-200 bg-white p-3 shadow-xl"
    role="dialog"
    aria-label="{{ __('Install the app') }}"
>
    <img src="/icons/icon-192.png" alt="" class="h-10 w-10 rounded-xl">
    <div class="min-w-0 flex-1">
        <p class="text-sm font-semibold">{{ __('Add :brand to your home screen', ['brand' => brand('name')]) }}</p>
        <p class="text-xs text-slate-500">{{ __('Faster bookings and order tracking, even on a slow connection.') }}</p>
    </div>
    <button type="button" class="btn btn-primary btn-sm" x-on:click="install">{{ __('Install') }}</button>
    <button type="button" class="text-slate-400 hover:text-slate-600" x-on:click="dismiss" aria-label="{{ __('Dismiss') }}">✕</button>
</div>
