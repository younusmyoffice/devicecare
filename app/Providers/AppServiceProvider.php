<?php

namespace App\Providers;

use App\Contracts\PaymentGateway;
use App\Contracts\ShippingProvider;
use App\Models\ContactMessage;
use App\Models\Setting;
use App\Models\WarrantyClaim;
use App\Services\Ai\AiClient;
use App\Services\Ai\AnthropicAiClient;
use App\Services\Ai\FakeAiClient;
use App\Services\Ai\ToolRegistry;
use App\Services\Ai\Tools\BuybackEstimate;
use App\Services\Ai\Tools\CheckPincode;
use App\Services\Ai\Tools\CreatePickupRequest;
use App\Services\Ai\Tools\CreateTicket;
use App\Services\Ai\Tools\HandoffToHuman;
use App\Services\Ai\Tools\ProductSearch;
use App\Services\Ai\Tools\RepairPriceEstimate;
use App\Services\Ai\Tools\RequestCallback;
use App\Services\Ai\Tools\ScrapRates;
use App\Services\Ai\Tools\SearchHelp;
use App\Services\Ai\Tools\TrackBuyback;
use App\Services\Ai\Tools\TrackOrder;
use App\Services\Ai\Tools\TrackPickup;
use App\Services\Ai\Tools\TrackRepair;
use App\Services\Ai\Tools\VerifyCustomer;
use App\Services\BackupPolicy;
use App\Services\Crm\CustomerTimeline;
use App\Services\Crm\LeadCapture;
use App\Services\NotificationService;
use App\Services\Payments\CashfreePaymentGateway;
use App\Services\Payments\PaymentManager;
use App\Services\Shipping\FakeShippingProvider;
use App\Services\Shipping\ShiprocketShippingProvider;
use App\Services\ShopAlerts;
use App\Services\VisitFunnel;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ToolRegistry::class, fn () => new ToolRegistry([
            new BuybackEstimate,
            new CheckPincode,
            new ProductSearch,
            new RepairPriceEstimate,
            new ScrapRates,
            new RequestCallback,
            new CreatePickupRequest,
            new CreateTicket,
            new HandoffToHuman,
            new VerifyCustomer,
            new TrackRepair,
            new TrackOrder,
            new TrackPickup,
            new TrackBuyback,
            new SearchHelp,
        ]));

        $this->app->singleton(AiClient::class, function () {
            return match (Setting::get('ai.driver', config('ai.driver'))) {
                'anthropic' => new AnthropicAiClient,
                'fake' => new FakeAiClient,
                default => throw new RuntimeException('Unsupported assistant driver.'),
            };
        });

        $this->app->singleton(PaymentManager::class, fn () => new PaymentManager);

        $this->app->singleton(PaymentGateway::class, fn () => $this->app->make(PaymentManager::class)->gateway());

        $this->app->singleton(ShippingProvider::class, function () {
            return config('services.shiprocket.driver') === 'shiprocket'
                ? new ShiprocketShippingProvider
                : new FakeShippingProvider;
        });
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            Event::listen(CommandStarting::class, function ($event): void {
                if (in_array($event->command, ['backup:run', 'backup:clean', 'backup:monitor'], true)
                    && ! BackupPolicy::enabled()) {
                    throw new RuntimeException('Backups run only on production.');
                }
            });
        }

        $notifyClaim = function (WarrantyClaim $claim): void {
            $job = $claim->repairJob;
            if ($job) {
                app(NotificationService::class)->send('warranty_update', $job->user, [
                    'code' => $job->code, 'status' => __($claim->status->label()), 'track_url' => route('track.show', $job->code),
                ]);
            }
        };
        WarrantyClaim::created($notifyClaim);
        WarrantyClaim::updated(function (WarrantyClaim $claim) use ($notifyClaim): void {
            if ($claim->wasChanged('status')) {
                $notifyClaim($claim);
            }
        });
        WarrantyClaim::created(fn ($claim) => app(ShopAlerts::class)->send('New warranty claim', $claim->repairJob?->code.' #'.$claim->id));
        ContactMessage::created(fn ($message) => app(ShopAlerts::class)->send('New contact message', 'Inbox reference #'.$message->id));
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
            $this->guardProductionServices();
        }

        app(VisitFunnel::class)->listen();
        app(CustomerTimeline::class)->listen();
        foreach (LeadCapture::FORMS as $source) {
            $source::created(fn (Model $record) => app(LeadCapture::class)->captureForm($record));
        }

        // Surface N+1 queries during development and in the test suite instead
        // of letting them reach production.
        Model::preventLazyLoading(! $this->app->isProduction());

        // The platform owner is never blocked by a missing granular permission.
        Gate::before(fn ($user) => method_exists($user, 'hasRole') && $user->hasRole('super_admin') ? true : null);

        // The browser E2E suite signs several personas in within a minute from
        // one IP; E2E_MODE only ever arrives from the Playwright dev server.
        $isLocal = $this->app->environment('local', 'testing');
        $otpPerPhone = ($isLocal || config('app.e2e_mode')) ? 30 : 3;
        $otpPerIp = ($isLocal || config('app.e2e_mode')) ? 120 : 10;

        RateLimiter::for('ai-chat', fn (Request $request) => [
            Limit::perMinute(20)->by('ai-ip:'.$request->ip()),
            Limit::perMinute(20)->by('ai-user:'.($request->user()?->getAuthIdentifier() ?? $request->ip())),
        ]);

        RateLimiter::for('otp', fn (Request $request) => [
            Limit::perMinute($otpPerPhone)->by($request->input('phone', $request->ip())),
            Limit::perMinute($otpPerIp)->by($request->ip()),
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

        if (config('payments.mode') !== 'live') {
            $missing[] = 'PAYMENT_MODE=live';
        }

        $active = $this->app->make(PaymentManager::class)->active();

        if ($active === []) {
            $missing[] = 'ACTIVE_PAYMENT_GATEWAYS';
        }

        if (in_array('razorpay', $active, true)) {
            foreach (['RAZORPAY_KEY' => 'services.razorpay.key', 'RAZORPAY_SECRET' => 'services.razorpay.secret', 'RAZORPAY_WEBHOOK_SECRET' => 'services.razorpay.webhook_secret'] as $env => $key) {
                if (! config($key)) {
                    $missing[] = $env;
                }
            }
        }

        if (in_array('cashfree', $active, true)) {
            if (! CashfreePaymentGateway::productionEndpointConfigured()) {
                $missing[] = 'CASHFREE_ENV=production and CASHFREE_BASE_URL=https://api.cashfree.com/pg';
            }
            foreach (['CASHFREE_CLIENT_ID' => 'payments.cashfree.client_id', 'CASHFREE_CLIENT_SECRET' => 'payments.cashfree.client_secret', 'CASHFREE_WEBHOOK_SECRET' => 'payments.cashfree.webhook_secret'] as $env => $key) {
                if (! config($key)) {
                    $missing[] = $env;
                }
            }
        }

        $payout = config('payments.payouts.driver');
        if (! in_array($payout, ['manual', 'cashfree', 'razorpayx'], true)) {
            $missing[] = 'PAYOUT_DRIVER';
        }
        if (in_array($payout, ['cashfree', 'razorpayx'], true)) {
            if (blank(config("payments.payouts.$payout.webhook_secret"))) {
                $missing[] = $payout === 'cashfree' ? 'CASHFREE_PAYOUT_WEBHOOK_SECRET' : 'RAZORPAYX_WEBHOOK_SECRET';
            }
            if ($payout === 'cashfree') {
                foreach (['services cashfree payout client id' => 'payments.payouts.cashfree.client_id', 'services cashfree payout secret' => 'payments.payouts.cashfree.client_secret'] as $env => $key) {
                    if (! config($key)) {
                        $missing[] = $env;
                    }
                }
            }

            if ($payout === 'razorpayx') {
                foreach (['RAZORPAYX_KEY' => 'payments.payouts.razorpayx.key', 'RAZORPAYX_SECRET' => 'payments.payouts.razorpayx.secret', 'RAZORPAYX_ACCOUNT_NUMBER' => 'payments.payouts.razorpayx.account_number'] as $env => $key) {
                    if (! config($key)) {
                        $missing[] = $env;
                    }
                }
            }
        }

        if (config('services.otp.driver') === 'log') {
            $missing[] = 'OTP_DRIVER (email or a real SMS provider)';
        }

        if (config('services.sms.driver') === 'log') {
            $missing[] = 'SMS_DRIVER (msg91, http or disabled)';
        } elseif (config('services.sms.driver') !== 'disabled' && ! config('services.sms.auth_key')) {
            $missing[] = 'MSG91_AUTH_KEY';
        }

        if (config('services.whatsapp.driver') === 'log') {
            $missing[] = 'WHATSAPP_DRIVER (http or disabled)';
        } elseif (config('services.whatsapp.driver') !== 'disabled' && ! config('services.whatsapp.token')) {
            $missing[] = 'WHATSAPP_API_TOKEN';
        }

        if (config('services.shiprocket.driver') === 'log') {
            $missing[] = 'SHIPPING_DRIVER (shiprocket or disabled)';
        } elseif (config('services.shiprocket.driver') !== 'disabled' && ! config('services.shiprocket.token')) {
            $missing[] = 'SHIPROCKET_TOKEN';
        }

        if (config('ai.enabled') && config('ai.driver') !== 'anthropic') {
            $missing[] = 'AI_DRIVER=anthropic';
        }

        if ($missing !== []) {
            throw new RuntimeException('Production is not configured. Set the following environment values: '.implode(', ', $missing).'.');
        }
    }
}
