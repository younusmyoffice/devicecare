@php
    $topCities = cache()->remember('nav.cities.'.(int) repair_only(), 3600, fn () => \App\Models\City::visible()->get());
    $activeCity = current_city();
@endphp
<div class="bg-brand-900 text-white">
    <div class="container-page flex items-center justify-between gap-3 py-2 text-xs">
        <form method="POST" action="{{ route('city.switch') }}" class="flex items-center gap-1.5">
            @csrf
            <input type="hidden" name="redirect" value="{{ url()->current() }}">
            <label for="city-picker" class="flex items-center gap-1">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4" aria-hidden="true"><path d="M12 21s-7-5.6-7-11a7 7 0 1 1 14 0c0 5.4-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>
                <span class="sr-only">{{ __("Your city") }}</span>
            </label>
            <select id="city-picker" name="city_slug" onchange="this.form.submit()" class="rounded bg-brand-800 px-2 py-1 text-xs text-white outline-none">
                @foreach ($topCities as $city)
                    <option value="{{ $city->slug }}" @selected($activeCity?->id === $city->id)>{{ $city->name }}</option>
                @endforeach
            </select>
        </form>

        <div class="flex items-center gap-3">
            <div class="flex items-center gap-1.5" role="group" aria-label="{{ __('Language') }}">
                <a href="{{ route('language.switch', 'en') }}" class="rounded px-1.5 py-0.5 {{ app()->getLocale() === 'en' ? 'bg-brand-800 font-semibold' : 'hover:text-accent-300' }}">{{ __("EN") }}</a>
                <span aria-hidden="true" class="text-brand-600">·</span>
                <a href="{{ route('language.switch', 'hi') }}" class="rounded px-1.5 py-0.5 {{ app()->getLocale() === 'hi' ? 'bg-brand-800 font-semibold' : 'hover:text-accent-300' }}">हिं</a>
            </div>
            <a href="{{ tel_link() }}" class="hidden items-center gap-1.5 hover:text-accent-300 sm:flex">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4" aria-hidden="true"><path d="M4 5c0-.6.4-1 1-1h3l2 5-2.5 1.5a11 11 0 0 0 5 5L14 13l5 2v3c0 .6-.4 1-1 1A15 15 0 0 1 4 5z"/></svg>
                {{ brand('phone') }}
            </a>
            <a href="{{ whatsapp_link() }}" target="_blank" rel="noopener" class="flex items-center gap-1.5 hover:text-accent-300">
                <svg viewBox="0 0 24 24" fill="currentColor" class="h-4 w-4" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm0 18a8 8 0 0 1-4.1-1.1l-.3-.2-3 .8.8-2.9-.2-.3A8 8 0 1 1 12 20z"/></svg>
                WhatsApp
            </a>
        </div>
    </div>
</div>
