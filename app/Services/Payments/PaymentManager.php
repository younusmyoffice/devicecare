<?php

namespace App\Services\Payments;

use App\Contracts\PaymentGateway;
use RuntimeException;

/**
 * Resolves the gateway requested at checkout and exposes the gateways the
 * admin has enabled in Settings → Payments.
 */
class PaymentManager
{
    /** @var array<string, PaymentGateway> */
    protected array $resolved = [];

    /**
     * @return list<string>
     */
    public function active(): array
    {
        $configured = setting('payments.active_gateways');

        $names = is_array($configured) ? $configured : config('payments.active', ['cashfree']);
        $names = array_values(array_intersect(array_map('strval', $names), ['razorpay', 'cashfree']));

        return $names === [] ? ['cashfree'] : $names;
    }

    public function default(): string
    {
        return $this->active()[0];
    }

    public function enabled(string $name): bool
    {
        return in_array($name, $this->active(), true);
    }

    public function isFakeMode(): bool
    {
        return config('payments.mode', 'fake') !== 'live';
    }

    /** A hosted environment must never settle money using a simulated gateway. */
    public static function simulationAllowed(): bool
    {
        if (app()->runningUnitTests() && PHP_SAPI === 'cli') {
            return true;
        }

        return app()->environment('local') && config('app.e2e_mode')
            && PHP_SAPI === 'cli-server'
            && in_array(request()->server('REMOTE_ADDR'), ['127.0.0.1', '::1'], true)
            && str_ends_with((string) config('database.connections.mysql.database'), '_e2e');
    }

    public function checkoutAvailable(): bool
    {
        return config('payments.show_online_links') && (! $this->isFakeMode() || self::simulationAllowed());
    }

    public function gateway(?string $name = null): PaymentGateway
    {
        if ($this->isFakeMode()) {
            abort_unless(self::simulationAllowed(), 403);

            return $this->resolved['fake'] ??= new FakePaymentGateway;
        }

        $name = $name ?: $this->default();

        return $this->resolved[$name] ??= match ($name) {
            'razorpay' => new RazorpayPaymentGateway,
            'cashfree' => new CashfreePaymentGateway,
            default => throw new RuntimeException("Unsupported payment gateway [{$name}]."),
        };
    }

    /**
     * Public checkout options for the storefront.
     *
     * @return list<array{name: string, label: string}>
     */
    public function options(): array
    {
        if (! $this->checkoutAvailable()) {
            return [];
        }

        return array_map(fn (string $name): array => [
            'name' => $name,
            'label' => match ($name) {
                'cashfree' => 'Cashfree',
                default => 'Razorpay',
            },
        ], $this->active());
    }
}
