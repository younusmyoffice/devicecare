<div
    x-data="{
        promptEvent: null,
        visible: false,
        ios: false,
        dismissed: localStorage.getItem('pwa_prompt_dismissed') === '1',
        standalone: window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true,
        get canShow() { return !this.dismissed && !this.standalone; },
        init() {
            const ua = window.navigator.userAgent;
            this.ios = /iPad|iPhone|iPod/.test(ua) && !window.MSStream;
        },
        prompt() {
            if (!this.promptEvent) return;
            this.promptEvent.prompt();
            this.promptEvent.userChoice.then(() => { this.promptEvent = null; this.visible = false; });
        },
        dismiss() { localStorage.setItem('pwa_prompt_dismissed', '1'); this.dismissed = true; }
    }"
    x-on:beforeinstallprompt.window.prevent="promptEvent = $event; visible = canShow"
    x-init="setTimeout(() => { if (ios && canShow) visible = true }, 4000)"
    x-show="visible && canShow"
    x-cloak
    class="fixed inset-x-3 bottom-3 z-40 mx-auto max-w-md rounded-2xl border border-slate-200 bg-white p-3 shadow-xl"
    role="dialog"
    aria-label="{{ __('Install the app') }}"
>
    <div class="flex items-center gap-3">
        <img src="/icons/icon-192.png" alt="" class="h-10 w-10 rounded-xl">
        <div class="min-w-0 flex-1">
            <p class="text-sm font-semibold">{{ __('Add :brand to your home screen', ['brand' => brand('name')]) }}</p>
            <p class="text-xs text-slate-500">{{ __('Faster bookings and order tracking, even on a slow connection.') }}</p>
        </div>
        <template x-if="!ios">
            <button type="button" class="btn-primary btn-sm" x-on:click="prompt">{{ __('Install') }}</button>
        </template>
        <button type="button" class="text-slate-400 hover:text-slate-600" x-on:click="dismiss" aria-label="{{ __('Dismiss') }}">✕</button>
    </div>

    <template x-if="ios">
        <div class="mt-3 rounded-xl bg-slate-50 p-3 text-xs text-slate-700">
            <p class="font-semibold">{{ __('To install on iPhone or iPad:') }}</p>
            <ol class="mt-1 list-decimal space-y-0.5 pl-4">
                <li>{{ __('Tap the Share button in Safari.') }}</li>
                <li>{{ __('Choose “Add to Home Screen”, then tap Add.') }}</li>
            </ol>
        </div>
    </template>
</div>
