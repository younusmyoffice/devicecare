<?php

use App\Models\City;
use App\Models\Setting;
use App\Support\Money;

if (! function_exists('money')) {
    function money(int|float|null $paise, bool $decimals = false): string
    {
        return Money::format((int) ($paise ?? 0), $decimals);
    }
}

if (! function_exists('setting')) {
    function setting(string $key, mixed $default = null): mixed
    {
        try {
            return Setting::get($key, $default);
        } catch (Throwable) {
            return $default;
        }
    }
}

if (! function_exists('brand')) {
    function brand(string $key, mixed $default = null): mixed
    {
        $stored = setting('brand.'.$key);

        return $stored !== null && $stored !== '' ? $stored : config('brand.'.$key, $default);
    }
}

if (! function_exists('feature_enabled')) {
    function feature_enabled(string $feature): bool
    {
        return (bool) config('features.'.$feature, false);
    }
}

if (! function_exists('repair_devices_label')) {
    /** Public wording for the devices the repair service accepts. */
    function repair_devices_label(): string
    {
        return feature_enabled('mobile_repair')
            ? __('laptop, MacBook, mobile and tablet')
            : __('laptop, MacBook and desktop computer');
    }
}

if (! function_exists('repair_service_modes_label')) {
    /** Public wording for how customers hand over a device for repair. */
    function repair_service_modes_label(): string
    {
        return feature_enabled('doorstep_repair')
            ? __('doorstep, shop visit or pickup/drop')
            : __('shop visit or pickup/drop');
    }
}

if (! function_exists('cookie_consent_allows')) {
    /**
     * Essential cookies always work; optional tools load only after "Accept all".
     * New optional scripts must call this helper (or x-optional-script) so they
     * stay blocked until the visitor opts in.
     */
    function cookie_consent_allows(string $category = 'optional'): bool
    {
        if ($category === 'essential') {
            return true;
        }

        return request()->cookie('cookie_consent') === 'all';
    }
}

if (! function_exists('gst_registered')) {
    function gst_registered(): bool
    {
        return (bool) config('brand.gst_registered', true);
    }
}

if (! function_exists('whatsapp_link')) {
    function whatsapp_link(?string $message = null): string
    {
        $number = preg_replace('/\D+/', '', (string) brand('whatsapp'));

        return 'https://wa.me/'.$number.($message ? '?text='.urlencode($message) : '');
    }
}

if (! function_exists('tel_link')) {
    function tel_link(): string
    {
        return 'tel:'.preg_replace('/[^\d+]/', '', (string) brand('phone'));
    }
}

if (! function_exists('current_city')) {
    function current_city(): ?City
    {
        $slug = session('city_slug') ?? request()->cookie('city_slug');

        return City::query()
            ->when($slug, fn ($q) => $q->where('slug', $slug))
            ->when(! $slug, fn ($q) => $q->where('is_active', true)->orderBy('sort_order'))
            ->first();
    }
}
