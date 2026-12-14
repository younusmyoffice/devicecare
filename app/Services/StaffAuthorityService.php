<?php

namespace App\Services;

use App\Enums\RepairStatus;
use App\Models\RepairJob;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Cancellation Policy "documented authority": only named roles may waive a
 * charge or return money, only up to an owner-set limit, and always with a
 * reason that stays in the audit log. Limits default to zero, so nothing is
 * allowed until the owner sets the amounts.
 */
class StaffAuthorityService
{
    public const WAIVE = 'waive';

    public const REFUND = 'refund';

    /** @return list<string> */
    public static function actions(): array
    {
        return [self::WAIVE, self::REFUND];
    }

    /** The limit in paise for this person and action. Zero means not allowed. */
    public function limitFor(?User $user, string $action): int
    {
        if (! $user || ! in_array($action, self::actions(), true)) {
            return 0;
        }

        $role = match (true) {
            $user->hasAnyRole(['super_admin', 'admin']) => 'admin',
            $user->hasRole('store_manager') => 'store_manager',
            default => null,
        };

        if (! $role) {
            return 0;
        }

        return max(0, (int) Setting::get("authority.{$role}.{$action}_limit", 0));
    }

    public function allows(?User $user, string $action, int $paise): bool
    {
        return $paise > 0 && $paise <= $this->limitFor($user, $action);
    }

    public function assert(?User $user, string $action, int $paise, string $reason = ''): void
    {
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['reason' => 'Record the reason for this exception.']);
        }

        if (! $this->allows($user, $action, $paise)) {
            throw ValidationException::withMessages([
                'amount' => 'This amount is above your authority limit ('.money($this->limitFor($user, $action)).'). Ask an admin.',
            ]);
        }
    }

    /** An authorisation for reconciliation only. Never debit a valid repair charge. */
    public function authoriseReturn(RepairJob $job, string $kind, string $reference, int $paise, string $reason, User $actor): void
    {
        DB::transaction(function () use ($job, $kind, $reference, $paise, $reason, $actor) {
            $job = RepairJob::lockForUpdate()->findOrFail($job->id);
            $reference = strtoupper(trim($reference));
            $returns = DB::table('repair_return_authorisations');
            $this->assert($actor, self::REFUND, $paise + (int) (clone $returns)->where('repair_job_id', $job->id)->sum('amount'), $reason);
            if ($paise <= 0 || ! in_array($kind, ['duplicate', 'wrong', 'unused_advance'], true)
                || ($kind === 'unused_advance' && ! in_array($job->status, [RepairStatus::Cancelled, RepairStatus::Rejected], true))
                || $reference === '' || (clone $returns)->where('reference', $reference)->exists()) {
                throw ValidationException::withMessages(['reference' => 'Use an unreconciled extra payment reference or an unused advance for cancelled or declined work.']);
            }
            $row = ['repair_job_id' => $job->id, 'staff_id' => $actor->id, 'amount' => $paise, 'reference' => $reference, 'kind' => $kind, 'reason' => trim($reason), 'created_at' => now()];
            $returns->insert($row);
            activity()->causedBy($actor)->performedOn($job)->withProperties($row)->log('Extra payment return authorised');
        });
    }

    /** Reduce the amount the customer pays and keep the reason with the job. */
    public function waiveRepairCharge(RepairJob $job, int $paise, string $reason, User $actor): RepairJob
    {
        return DB::transaction(function () use ($job, $paise, $reason, $actor) {
            $job = RepairJob::lockForUpdate()->findOrFail($job->id);
            $this->assert($actor, self::WAIVE, $paise + (int) $job->waived_amount, $reason);
            if ($paise <= 0 || ! $job->approved_at || $job->invoice()->exists() || $job->status === RepairStatus::Completed) {
                throw ValidationException::withMessages(['amount' => 'Only approved, uninvoiced charges can be waived.']);
            }

            if (in_array($job->status, [RepairStatus::Cancelled, RepairStatus::Rejected], true)) {
                throw ValidationException::withMessages(['amount' => 'A closed repair has no charge to waive.']);
            }

            if ($paise > $job->invoiceTotal() - $job->amount_paid) {
                throw ValidationException::withMessages(['amount' => 'The waiver is more than the amount due.']);
            }

            $job->update([
                'waived_amount' => $job->waived_amount + $paise,
                'waived_reason' => trim($reason),
                'waived_by' => $actor->id,
                'waived_at' => now(),
            ]);

            activity()->causedBy($actor)->performedOn($job)->withProperties([
                'paise' => $paise, 'reason' => trim($reason),
            ])->log('Repair charge waived');

            return $job->fresh();
        });
    }
}
