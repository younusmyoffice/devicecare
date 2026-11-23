<x-filament-panels::page>
    <form wire:submit="save" class="space-y-6">
        {{ $this->form }}

        <x-filament::button type="submit">
            Save payment settings
        </x-filament::button>
    </form>

    <x-filament::section class="mt-6">
        <x-slot name="heading">Webhook URLs</x-slot>

        <p class="text-sm text-gray-600 dark:text-gray-400">
            Add these in the gateway dashboard. Cashfree signs webhooks with <code>base64(HMAC-SHA256(timestamp + raw body))</code>.
        </p>

        <ul class="mt-3 space-y-1 text-sm">
            <li>Razorpay: <code>{{ url('/webhooks/razorpay') }}</code> — events <code>payment.captured</code>, <code>payment.failed</code>, <code>refund.processed</code></li>
            <li>Cashfree: <code>{{ url('/webhooks/cashfree') }}</code> — events <code>PAYMENT_SUCCESS_WEBHOOK</code>, <code>PAYMENT_FAILED_WEBHOOK</code>, <code>REFUND_STATUS_WEBHOOK</code></li>
        </ul>

        <p class="mt-3 text-xs text-gray-500">
            Payout driver: <strong>{{ config('payments.payouts.driver', 'manual') }}</strong>.
            Payout webhook: <code>{{ url('/webhooks/payouts') }}</code>
        </p>
    </x-filament::section>
</x-filament-panels::page>
