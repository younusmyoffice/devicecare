<?php

use App\Models\City;
use App\Models\Setting;
use App\Support\Money;
use Carbon\CarbonInterface;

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
        if ($key === 'name' && strcasecmp(trim((string) $stored), 'DeviceCare') === 0) {
            return config('brand.name');
        }

        return $stored !== null && $stored !== '' ? $stored : config('brand.'.$key, $default);
    }
}

if (! function_exists('feature_enabled')) {
    function feature_enabled(string $feature): bool
    {
        return (bool) config('features.'.$feature, false);
    }
}

function repair_only(): bool
{
    return feature_enabled('repairs') && ! (feature_enabled('shop') || feature_enabled('buyback') || feature_enabled('scrap') || feature_enabled('amc') || feature_enabled('mobile_repair') || feature_enabled('doorstep_repair'));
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

/** One source for the shop hours shown on the site, the wizard and the panels. */
if (! function_exists('shop_hours')) {
    function shop_hours(): string
    {
        return (string) (brand('hours') ?: config('brand.hours', 'Mon–Sat, 9:00–20:00'));
    }
}

if (! function_exists('shop_is_closed_on')) {
    /** The shop is closed on Sunday. */
    function shop_is_closed_on(CarbonInterface $date): bool
    {
        return $date->isSunday();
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
        $slug = repair_only() ? 'bengaluru' : (session('city_slug') ?? request()->cookie('city_slug'));

        return City::query()
            ->when($slug, fn ($q) => $q->where('slug', $slug))
            ->when(! $slug, fn ($q) => $q->where('is_active', true)->orderBy('sort_order'))
            ->first();
    }
}
