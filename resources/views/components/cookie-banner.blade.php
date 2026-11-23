@php($privacyUrl = route('pages.show', 'privacy-policy'))
<div
    x-data="{ shown: ! localStorage.getItem('cookie_consent') }"
    x-show="shown"
    x-cloak
    class="fixed inset-x-3 bottom-20 z-40 mx-auto max-w-3xl rounded-2xl border border-slate-200 bg-white p-4 shadow-xl sm:bottom-6 sm:p-5"
    role="dialog"
    aria-label="{{ __('Cookie consent') }}"
>
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-xs leading-relaxed text-slate-600 sm:text-sm">
            {{ __('We use essential cookies to keep you signed in, remember your cart and secure payments. No advertising or third-party tracking cookies are set.') }}
            <a href="{{ $privacyUrl }}" class="underline">{{ __('Privacy policy') }}</a>
        </p>
        <div class="flex shrink-0 gap-2">
            <button
                type="button"
                class="btn-primary btn-sm"
                x-on:click="localStorage.setItem('cookie_consent', 'essential'); shown = false"
            >{{ __('Got it') }}</button>
        </div>
    </div>
</div>
