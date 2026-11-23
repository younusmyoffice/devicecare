<?php

namespace App\Providers;

use App\Contracts\PaymentGateway;
use App\Contracts\ShippingProvider;
use App\Services\Payments\FakePaymentGateway;
use App\Services\Payments\RazorpayPaymentGateway;
use App\Services\Shipping\FakeShippingProvider;
use App\Services\Shipping\ShiprocketShippingProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PaymentGateway::class, function () {
            if (config('services.razorpay.driver') === 'razorpay') {
                return new RazorpayPaymentGateway;
            }

            if ($this->app->environment('production')) {
                throw new RuntimeException('PAYMENT_DRIVER must be "razorpay" in production. The fake payment gateway is disabled.');
            }

            return new FakePaymentGateway;
        });

        $this->app->singleton(ShippingProvider::class, function () {
            return config('services.shiprocket.driver') === 'shiprocket'
                ? new ShiprocketShippingProvider
                : new FakeShippingProvider;
        });
    }

    public function boot(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
            $this->guardProductionServices();
        }

        RateLimiter::for('otp', fn (Request $request) => [
            Limit::perMinute(3)->by($request->input('phone', $request->ip())),
            Limit::perMinute(10)->by($request->ip()),
        ]);

        RateLimiter::for('forms', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));

        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(60)->by($request->user()?->id ?: $request->ip()));

        RateLimiter::for('webhooks', fn (Request $request) => Limit::perMinute(120)->by($request->ip()));
    }

    /**
     * Fail fast instead of silently running a production site on fake drivers.
     */
    protected function guardProductionServices(): void
    {
        $missing = [];

        if (config('services.razorpay.driver') !== 'razorpay') {
            $missing[] = 'PAYMENT_DRIVER=razorpay';
        }

        foreach (['RAZORPAY_KEY' => 'services.razorpay.key', 'RAZORPAY_SECRET' => 'services.razorpay.secret', 'RAZORPAY_WEBHOOK_SECRET' => 'services.razorpay.webhook_secret'] as $env => $key) {
            if (! config($key)) {
                $missing[] = $env;
            }
        }

        if (config('services.otp.driver') === 'log') {
            $missing[] = 'OTP_DRIVER (a real SMS provider)';
        }

        if (config('services.sms.driver') === 'log') {
            $missing[] = 'SMS_DRIVER (msg91 or http)';
        } elseif (! config('services.sms.auth_key')) {
            $missing[] = 'MSG91_AUTH_KEY';
        }

        if (config('services.whatsapp.driver') === 'log') {
            $missing[] = 'WHATSAPP_DRIVER';
        } elseif (! config('services.whatsapp.token')) {
            $missing[] = 'WHATSAPP_API_TOKEN';
        }

        if (config('services.shiprocket.driver') === 'log') {
            $missing[] = 'SHIPPING_DRIVER=shiprocket';
        } elseif (! config('services.shiprocket.token')) {
            $missing[] = 'SHIPROCKET_TOKEN';
        }

        if ($missing !== []) {
            throw new RuntimeException('Production is not configured. Set the following environment values: '.implode(', ', $missing).'.');
        }
    }
}
