@php($privacyUrl = route('pages.show', 'privacy-policy'))
@php($chosen = request()->cookie('cookie_consent'))

{{-- Fixed and always in the DOM so the footer link can reopen it without a
     reload. It stays hidden for visitors who have already chosen, and being
     fixed it never contributes to layout shift. --}}
<div
    id="cookie-banner"
    data-cookie-banner
    @if ($chosen) hidden @endif
    class="fixed inset-x-3 bottom-20 z-40 mx-auto max-w-3xl rounded-2xl border border-slate-200 bg-white p-4 shadow-xl lg:bottom-6 sm:p-5"
    role="dialog"
    aria-modal="false"
    aria-labelledby="cookie-banner-title"
    aria-describedby="cookie-banner-text"
>
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 id="cookie-banner-title" class="text-sm font-semibold text-slate-900">{{ __('Cookies and local storage') }}</h2>
            <p id="cookie-banner-text" class="mt-1 text-xs leading-relaxed text-slate-600 sm:text-sm">
                {{ __('We use essential cookies and local storage for login sessions, security tokens and preferences. Essential cookies are needed for login and security, so they cannot be turned off on our site. You can accept all cookies or choose essential cookies only.') }}
                <a href="{{ $privacyUrl }}" class="underline">{{ __('Privacy policy') }}</a>
            </p>
            <p class="mt-1 text-[11px] text-slate-500">{{ __('You can change your choice at any time from the Cookie settings link at the bottom of every page.') }}</p>
        </div>
        <div class="flex shrink-0 flex-wrap gap-2">
            <button type="button" class="btn-primary btn-sm" data-cookie-value="all">{{ __('Accept all') }}</button>
            <button type="button" class="btn-outline btn-sm" data-cookie-value="essential">{{ __('Essential only') }}</button>
        </div>
    </div>
</div>

<script>
    (function () {
        function start() {
            var banner = document.querySelector('[data-cookie-banner]');
            if (!banner) { return; }

            banner.hidden = !!(window.dcConsent && window.dcConsent.value());

            banner.querySelectorAll('[data-cookie-value]').forEach(function (button) {
                button.addEventListener('click', function () {
                    var value = button.getAttribute('data-cookie-value');
                    window.dcConsent.set(value);
                    banner.hidden = true;

                    fetch('{{ route('consent.cookie') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                        },
                        body: JSON.stringify({ value: value }),
                    }).catch(function () {});
                });
            });

            document.querySelectorAll('[data-cookie-settings]').forEach(function (link) {
                link.addEventListener('click', function (event) {
                    event.preventDefault();
                    banner.hidden = false;
                    var first = banner.querySelector('[data-cookie-value]');
                    if (first) { first.focus(); }
                });
            });
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', start);
        } else {
            start();
        }
    })();
</script>
