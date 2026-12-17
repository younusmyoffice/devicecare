<?php

namespace App\Services\Payouts;

use App\Enums\PayoutMethod;
use App\Enums\PayoutStatus;
use App\Models\Payout;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Creates payout records, drives the configured payout gateway, records
 * failures for retry and produces receipts. Every attempt is kept.
 */
class PayoutService
{
    public function __construct(protected PayoutManager $manager) {}

    /**
     * @param  array{name?: string, vpa?: string, account?: string, ifsc?: string, phone?: string, email?: string}  $beneficiary
     */
    public function send(
        Model $payable,
        int $amountPaise,
        PayoutMethod $method,
        array $beneficiary = [],
        ?User $actor = null,
        ?string $notes = null,
        ?string $reference = null,
        bool $validateBeneficiary = true,
    ): Payout {
        if ($amountPaise <= 0) {
            throw ValidationException::withMessages(['amount' => 'The payout amount must be greater than zero.']);
        }

        if ($validateBeneficiary) {
            $this->validateBeneficiary($method, $beneficiary);
        }

        $existing = Payout::where('payable_type', $payable::class)
            ->where('payable_id', $payable->getKey())
            ->whereIn('status', [PayoutStatus::Paid->value, PayoutStatus::Manual->value, PayoutStatus::Processing->value])
            ->latest('id')
            ->first();

        if ($existing) {
            return $existing;
        }

        $driver = $this->manager->driver();
        $method = $this->normaliseMethod($method, $beneficiary);

        $payout = Payout::create([
            'payable_type' => $payable::class,
            'payable_id' => $payable->getKey(),
            'amount' => $amountPaise,
            'method' => $method,
            'gateway' => $driver->name(),
            'status' => PayoutStatus::Pending,
            'reference' => $reference ?: 'POUT-'.strtoupper(Str::random(8)),
            'idempotency_key' => 'payout:'.$payable::class.':'.$payable->getKey().':'.Str::lower(Str::random(12)),
            'beneficiary_name' => $beneficiary['name'] ?? null,
            'beneficiary_vpa' => $beneficiary['vpa'] ?? null,
            'beneficiary_account' => $beneficiary['account'] ?? null,
            'beneficiary_ifsc' => $beneficiary['ifsc'] ?? null,
            'paid_by' => $driver->name() === 'manual' ? $actor?->id : null,
            'paid_at' => null,
            'notes' => $notes,
        ]);

        $this->dispatch($payout, $beneficiary, $actor);

        return $payout->fresh();
    }

    /**
     * Retry a failed payout, reusing the stored beneficiary.
     */
    public function retry(Payout $payout, ?User $actor = null): Payout
    {
        if (! in_array($payout->status, [PayoutStatus::Failed, PayoutStatus::Reversed], true)) {
            throw ValidationException::withMessages(['payout' => 'Only failed payouts can be retried.']);
        }

        $payout->update([
            'status' => PayoutStatus::Pending,
            'failure_reason' => null,
            'gateway' => $this->manager->driver()->name(),
            'paid_by' => null,
        ]);

        $this->dispatch($payout->fresh(), [
            'name' => $payout->beneficiary_name,
            'vpa' => $payout->beneficiary_vpa,
            'account' => $payout->beneficiary_account,
            'ifsc' => $payout->beneficiary_ifsc,
        ], $actor);

        return $payout->fresh();
    }

    /**
     * @param  array<string, mixed>  $beneficiary
     */
    protected function dispatch(Payout $payout, array $beneficiary, ?User $actor): void
    {
        $driver = $this->manager->driver($payout->gateway ?: null);

        $payout->increment('attempts');

        try {
            if ($driver->isFake() && ! app()->environment('local', 'testing') && app()->environment('production')) {
                throw new \RuntimeException('The fake payout driver cannot run in production.');
            }

            $beneficiaryId = null;

            if (! $driver->isFake() && $driver->name() !== 'manual') {
                $beneficiaryId = $driver->createBeneficiary([
                    'name' => $beneficiary['name'] ?? 'mydeviceservice customer',
                    'phone' => $beneficiary['phone'] ?? null,
                    'email' => $beneficiary['email'] ?? null,
                    'vpa' => $beneficiary['vpa'] ?? null,
                    'account' => $beneficiary['account'] ?? null,
                    'ifsc' => $beneficiary['ifsc'] ?? null,
                ])['id'];
            }

            $result = $driver->initiatePayout([
                'id' => (string) $payout->id,
                'amount' => $payout->amount,
                'reference' => $payout->reference,
                'beneficiary_id' => $beneficiaryId,
                'vpa' => $beneficiary['vpa'] ?? null,
                'account' => $beneficiary['account'] ?? null,
                'ifsc' => $beneficiary['ifsc'] ?? null,
                'name' => $beneficiary['name'] ?? null,
                'notes' => $payout->notes,
            ]);

            $status = match ($result['status']) {
                'paid' => PayoutStatus::Paid,
                'manual' => PayoutStatus::Manual,
                'processing', 'pending', 'queued' => PayoutStatus::Processing,
                default => PayoutStatus::Failed,
            };

            $payout->update([
                'gateway_payout_id' => $result['id'] ?: null,
                'status' => $status,
                'paid_at' => $status->isFinal() && $status !== PayoutStatus::Failed ? now() : null,
                'failure_reason' => $status === PayoutStatus::Failed ? (string) ($result['raw']['reason'] ?? 'Gateway rejected the payout') : null,
                'raw' => $result['raw'] ?? $result,
            ]);

            if ($payout->payable) {
                activity()
                    ->performedOn($payout->payable)
                    ->causedBy($actor)
                    ->withProperties(['payout_id' => $payout->id, 'amount' => $payout->amount, 'status' => $status->value, 'gateway' => $payout->gateway])
                    ->log('Payout '.$status->value);
            }
        } catch (\Throwable $e) {
            Log::error('Payout failed', ['payout' => $payout->id, 'error' => $e->getMessage()]);

            $payout->update([
                'status' => PayoutStatus::Failed,
                'failure_reason' => Str::limit($e->getMessage(), 250),
            ]);

            throw ValidationException::withMessages(['payout' => 'Payout failed: '.$e->getMessage()]);
        }
    }

    /**
     * @param  array<string, mixed>  $beneficiary
     */
    protected function validateBeneficiary(PayoutMethod $method, array $beneficiary): void
    {
        $errors = [];

        if (blank($beneficiary['name'] ?? null)) {
            $errors['beneficiary.name'] = 'Beneficiary name is required.';
        }

        if ($method === PayoutMethod::Upi && ! preg_match('/^[a-zA-Z0-9._-]{2,}@[a-zA-Z]{2,}$/', (string) ($beneficiary['vpa'] ?? ''))) {
            $errors['beneficiary.vpa'] = 'Enter a valid UPI ID (for example name@bank).';
        }

        if ($method === PayoutMethod::Bank) {
            if (! preg_match('/^\d{9,18}$/', (string) ($beneficiary['account'] ?? ''))) {
                $errors['beneficiary.account'] = 'Enter a valid bank account number.';
            }

            if (! preg_match('/^[A-Z]{4}0[A-Z0-9]{6}$/', strtoupper((string) ($beneficiary['ifsc'] ?? '')))) {
                $errors['beneficiary.ifsc'] = 'Enter a valid IFSC code.';
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    protected function normaliseMethod(PayoutMethod $method, array $beneficiary): PayoutMethod
    {
        if ($method === PayoutMethod::Bank && ! empty($beneficiary['vpa']) && empty($beneficiary['account'])) {
            return PayoutMethod::Upi;
        }

        return $method;
    }

    public function markFromWebhook(Payout $payout, string $status, ?string $gatewayId = null, array $raw = []): Payout
    {
        $mapped = match (strtolower($status)) {
            'paid', 'processed', 'success' => PayoutStatus::Paid,
            'failed', 'rejected' => PayoutStatus::Failed,
            'reversed' => PayoutStatus::Reversed,
            'processing', 'pending', 'queued' => PayoutStatus::Processing,
            default => null,
        };

        return DB::transaction(function () use ($payout, $mapped, $gatewayId, $raw) {
            $current = Payout::lockForUpdate()->findOrFail($payout->id);
            if (! $mapped || $current->gateway !== $payout->gateway || $current->reference !== $payout->reference
                || ($gatewayId && $current->gateway_payout_id && $current->gateway_payout_id !== $current->reference
                    && $current->gateway_payout_id !== $gatewayId && $current->gateway !== 'fake')
                || ($current->status->isFinal() && ! ($current->status === PayoutStatus::Paid && $mapped === PayoutStatus::Reversed))) {
                return $current;
            }
            $current->update([
                'gateway_payout_id' => $gatewayId ?: $current->gateway_payout_id,
                'status' => $mapped,
                'paid_at' => $mapped === PayoutStatus::Paid ? now() : $current->paid_at,
                'raw' => $raw ?: $current->raw,
            ]);

            return $current;
        });
    }

    /**
     * Poll every processing payout (scheduled command) and reconcile.
     */
    public function poll(): int
    {
        $checked = 0;

        Payout::where('status', PayoutStatus::Processing)->whereNotNull('gateway_payout_id')->chunkById(50, function ($payouts) use (&$checked) {
            foreach ($payouts as $payout) {
                try {
                    $result = $this->manager->driver($payout->gateway)->fetchStatus($payout->gateway_payout_id);
                    $this->markFromWebhook($payout, $result['status'], $result['id']);
                    $checked++;
                } catch (\Throwable $e) {
                    Log::warning('Payout status poll failed', ['payout' => $payout->id, 'error' => $e->getMessage()]);
                }
            }
        });

        return $checked;
    }

    public function receipt(Payout $payout): string
    {
        return Pdf::loadView('pdf.payout-receipt', [
            'payout' => $payout->load('payable', 'paidBy'),
            'brand' => [
                'name' => brand('name'),
                'phone' => brand('phone'),
                'email' => brand('email'),
                'address' => brand('address'),
                'gstin' => gst_registered() ? brand('gstin') : null,
            ],
        ])->setPaper('a4')->output();
    }
}
