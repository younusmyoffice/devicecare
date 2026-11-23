@props(['compact' => false])

{{-- Public "install our app" block. Works on Android/Chrome (native prompt),
     iOS Safari (manual instructions) and hides itself when already installed. --}}
<div
    x-data="{
        promptEvent: null,
        ios: /iPad|iPhone|iPod/.test(window.navigator.userAgent),
        standalone: window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true,
        installed: false,
        prompt() {
            if (!this.promptEvent) return;
            this.promptEvent.prompt();
            this.promptEvent.userChoice.then((choice) => {
                if (choice.outcome === 'accepted') this.installed = true;
                this.promptEvent = null;
            });
        }
    }"
    x-on:appinstalled.window="installed = true"
    x-on:beforeinstallprompt.window.prevent="promptEvent = $event"
    x-show="!standalone && !installed"
    x-cloak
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
                class="btn-primary whitespace-nowrap"
                x-show="!ios && promptEvent"
                x-on:click="prompt"
            >{{ __('Install app') }}</button>
            <p class="hidden text-xs text-slate-600 sm:block" x-show="ios">
                {{ __('On iPhone/iPad: tap Share, then “Add to Home Screen”.') }}
            </p>
            <p class="text-xs text-slate-500" x-show="!ios && !promptEvent">
                {{ __('Open this site in Chrome or Edge, then choose “Install app” from the browser menu.') }}
            </p>
        </div>
    </div>
</div>
