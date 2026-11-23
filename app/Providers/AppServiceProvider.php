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

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PaymentGateway::class, function () {
            if (config('services.razorpay.driver') === 'razorpay'
                && config('services.razorpay.key')
                && config('services.razorpay.secret')) {
                return new RazorpayPaymentGateway;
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
        }

        RateLimiter::for('otp', fn (Request $request) => [
            Limit::perMinute(3)->by($request->input('phone', $request->ip())),
            Limit::perMinute(10)->by($request->ip()),
        ]);

        RateLimiter::for('forms', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));

        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(60)->by($request->user()?->id ?: $request->ip()));

        RateLimiter::for('webhooks', fn (Request $request) => Limit::perMinute(120)->by($request->ip()));
    }
}
