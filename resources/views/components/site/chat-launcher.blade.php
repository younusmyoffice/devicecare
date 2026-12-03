@if (setting('ai.enabled', config('ai.enabled')))
    <button type="button" class="fixed bottom-24 right-3 z-40 rounded-full bg-brand-800 px-4 py-3 text-sm font-semibold text-white shadow-lg lg:bottom-24"
        aria-haspopup="dialog" onclick="const panel = document.getElementById('support-dialog'); panel.showModal(); if (!panel.querySelector('iframe')) panel.append(panel.querySelector('template').content.cloneNode(true))">{{ __('DeviceCare support') }}</button>
    <dialog onclose="this.querySelector('iframe')?.remove()" id="support-dialog" aria-label="{{ __('DeviceCare support') }}" class="fixed inset-0 m-0 h-dvh max-h-none w-full max-w-none bg-white p-0 backdrop:bg-black/40 sm:inset-auto sm:bottom-4 sm:right-4 sm:h-[38rem] sm:max-h-[95dvh] sm:w-96 sm:rounded-xl">
        <form method="dialog" class="flex justify-end border-b p-2"><button class="px-3 py-1" autofocus>{{ __('Close chat') }}</button></form>
        <template><iframe title="{{ __('DeviceCare support') }}" class="h-[calc(100%-3rem)] w-full" src="{{ route('support.chat') }}"></iframe></template>
    </dialog>
@endif
