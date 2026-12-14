<?php

namespace App\Services;

use App\Enums\RepairStatus;
use App\Models\RepairJob;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Devices that stay at the shop after the repair is ready. Reminders always run.
 * The written notice and abandonment steps need the owner-approved switch, and
 * abandonment needs an admin and the full waiting period.
 */
class UnclaimedDeviceService
{
    /** Reminder milestones in days after the device became ready. */
    public const REMINDER_DAYS = [7, 30, 90];

    public const ABANDON_AFTER_NOTICE_DAYS = 30;

    public function processEnabled(): bool
    {
        $value = Setting::get('repairs.unclaimed_process', false);

        return filter_var($value, FILTER_VALIDATE_BOOL);
    }

    /** Send every reminder that is due and open a staff call task for each one. */
    public function sendDueReminders(?User $actor = null): int
    {
        $sent = 0;

        RepairJob::query()
            ->where('status', 'ready')
            ->whereNotNull('ready_at')
            ->whereNull('abandoned_at')
            ->where('unclaimed_reminders_sent', '<', count(self::REMINDER_DAYS))
            ->orderBy('id')
            ->chunkById(100, function ($jobs) use (&$sent, $actor) {
                foreach ($jobs as $job) {
                    foreach (self::REMINDER_DAYS as $index => $days) {
                        if ($index < $job->unclaimed_reminders_sent || now()->lt($job->ready_at->copy()->addDays($days))) {
                            continue;
                        }

                        $sent += DB::transaction(function () use ($job, $index, $days, $actor) {
                            $current = RepairJob::lockForUpdate()->findOrFail($job->id);
                            if ($current->status !== RepairStatus::Ready || $current->abandoned_at || $current->unclaimed_reminders_sent !== $index || ! $current->user?->email) {
                                return 0;
                            }
                            $this->sendReminder($current, $days, $actor);

                            return 1;
                        });
                    }
                }
            });

        return $sent;
    }

    public function sendAbandonmentNotice(RepairJob $job, User $actor): RepairJob
    {
        return DB::transaction(function () use ($job, $actor) {
            $job = RepairJob::lockForUpdate()->findOrFail($job->id);
            if (! $actor->hasAnyRole(['admin', 'super_admin', 'store_manager']) || $job->status !== RepairStatus::Ready || ! $job->user?->email) {
                throw ValidationException::withMessages(['unclaimed' => 'A manager and an uncollected device with an email are required.']);
            }
            if (! $this->processEnabled()) {
                throw ValidationException::withMessages(['unclaimed' => 'The unclaimed-device process is switched off.']);
            }

            if (! $job->ready_at) {
                throw ValidationException::withMessages(['unclaimed' => 'Only a ready, uncollected device can get a notice.']);
            }

            if ($job->abandonment_notice_at !== null) {
                throw ValidationException::withMessages(['unclaimed' => 'A notice was already sent on '.$job->abandonment_notice_at->format('d M Y').'.']);
            }

            if ($job->ready_at->copy()->addMonthsNoOverflow(6)->isFuture()) {
                throw ValidationException::withMessages(['unclaimed' => 'The device must be with us for six months first.']);
            }

            if ($job->unclaimed_reminders_sent < count(self::REMINDER_DAYS)) {
                throw ValidationException::withMessages(['unclaimed' => 'Send all three reminders before the notice.']);
            }

            $job->update([
                'abandonment_notice_at' => now(),
                'abandonment_notice_by' => $actor->id,
            ]);

            $this->notify($job->fresh(), 'repair_abandonment_notice');
            $this->callTask($job, 'Call the customer about the uncollected device notice for '.$job->code);

            activity()->causedBy($actor)->performedOn($job)->log('Notice of abandonment sent');

            return $job->fresh();
        });
    }

    public function markAbandoned(RepairJob $job, string $reason, User $actor): RepairJob
    {
        return DB::transaction(function () use ($job, $reason, $actor) {
            $job = RepairJob::lockForUpdate()->findOrFail($job->id);
            if (! $actor->hasAnyRole(['admin', 'super_admin', 'store_manager']) || $job->status !== RepairStatus::Ready || ! $job->user?->email) {
                throw ValidationException::withMessages(['unclaimed' => 'A manager and an uncollected device with an email are required.']);
            }
            if (! $this->processEnabled()) {
                throw ValidationException::withMessages(['unclaimed' => 'The unclaimed-device process is switched off.']);
            }

            if (! $actor->hasAnyRole(['super_admin', 'admin'])) {
                throw ValidationException::withMessages(['unclaimed' => 'Only an admin may mark a device abandoned.']);
            }

            if (trim($reason) === '') {
                throw ValidationException::withMessages(['abandoned_reason' => 'Give the reason and where the device went.']);
            }

            if ($job->abandoned_at !== null) {
                throw ValidationException::withMessages(['unclaimed' => 'This device is already marked abandoned.']);
            }

            if ($job->abandonment_notice_at === null) {
                throw ValidationException::withMessages(['unclaimed' => 'Send the written notice first.']);
            }

            if ($job->abandonment_notice_at->copy()->addDays(self::ABANDON_AFTER_NOTICE_DAYS)->isFuture()) {
                throw ValidationException::withMessages(['unclaimed' => 'Wait 30 days after the notice before marking the device abandoned.']);
            }

            $job->update([
                'abandoned_at' => now(),
                'abandoned_reason' => trim($reason),
                'abandoned_by' => $actor->id,
            ]);

            activity()->causedBy($actor)->performedOn($job)->withProperties(['reason' => trim($reason)])->log('Device marked abandoned — disposed or recycled');

            return $job->fresh();
        });
    }

    protected function sendReminder(RepairJob $job, int $days, ?User $actor): void
    {
        $job->update([
            'unclaimed_reminders_sent' => $job->unclaimed_reminders_sent + 1,
            'last_unclaimed_reminder_at' => now(),
        ]);

        $this->notify($job, 'repair_unclaimed');
        $this->callTask($job, 'Call the customer: ready device '.$job->code.' not collected after '.$days.' days');

        activity()->causedBy($actor)->performedOn($job)->withProperties(['day' => $days])->log('Uncollected-device reminder sent');
    }

    protected function notify(RepairJob $job, string $key): void
    {
        app(NotificationService::class)->send($key, $job->user, [
            'name' => $job->user?->name ?? 'Customer',
            'code' => $job->code,
            'device' => $job->deviceLabel(),
            'track_url' => route('track.show', $job->code),
        ], null, $job->user?->email);
    }

    protected function callTask(RepairJob $job, string $body): void
    {
        DB::table('crm_follow_ups')->insert([
            'user_id' => $job->user_id,
            'body' => $body,
            'due_on' => today()->toDateString(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
