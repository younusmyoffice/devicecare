@php($privacyUrl = route('pages.show', 'privacy-policy'))

@if (! request()->cookie('cookie_consent'))
    <div
        id="cookie-banner"
        class="fixed inset-x-3 {{ setting('ai.enabled', config('ai.enabled')) ? 'bottom-40' : 'bottom-20' }} z-40 mx-auto max-w-3xl rounded-2xl border border-slate-200 bg-white p-4 shadow-xl lg:bottom-6 sm:p-5"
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
                    data-cookie-accept
                >{{ __('Got it') }}</button>
            </div>
        </div>
    </div>

    <script>
        document.querySelector('[data-cookie-accept]')?.addEventListener('click', function () {
            document.cookie = 'cookie_consent=essential; path=/; max-age=31536000; samesite=lax';
            document.getElementById('cookie-banner')?.remove();
        });
    </script>
@endif
