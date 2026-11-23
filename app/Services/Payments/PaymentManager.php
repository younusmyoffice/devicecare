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

        $names = is_array($configured) ? $configured : config('payments.active', ['razorpay']);
        $names = array_values(array_intersect(array_map('strval', $names), ['razorpay', 'cashfree']));

        if ($names === []) {
            $names = ['razorpay'];
        }

        if ($this->isFakeMode()) {
            return ['razorpay'];
        }

        return $names;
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
        return config('services.razorpay.driver') !== 'razorpay';
    }

    public function gateway(?string $name = null): PaymentGateway
    {
        if ($this->isFakeMode()) {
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
        return array_map(fn (string $name): array => [
            'name' => $name,
            'label' => match ($name) {
                'cashfree' => 'Cashfree',
                default => 'Razorpay',
            },
        ], $this->active());
    }
}
