<x-layouts.site title="You are offline" noindex>
    <div class="container-page py-20 text-center">
        <div class="mx-auto max-w-md">
            <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-brand-50 text-brand-700">
                <svg class="h-8 w-8" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.288 15.038a5.25 5.25 0 017.424 0M5.106 11.856c3.807-3.808 9.98-3.808 13.788 0M1.924 8.674c5.565-5.565 14.587-5.565 20.152 0M12 18.75h.008v.008H12v-.008z"/></svg>
            </div>
            <h1 class="mt-5 text-2xl font-bold">{{ __("You're offline") }}</h1>
            <p class="mt-2 text-sm text-slate-600">
                {{ __("This page needs a connection. Your cart and account pages are never cached for privacy.") }}
                {{ __("Reconnect and try again — or call us to book a repair.") }}
            </p>
            <div class="mt-5 flex justify-center gap-3">
                <a href="{{ url('/') }}" class="btn btn-primary">{{ __("Retry") }}</a>
                <a href="{{ tel_link() }}" class="btn btn-secondary">{{ __("Call us") }}</a>
            </div>
        </div>
    </div>
</x-layouts.site>
