<?php

namespace App\Services;

use App\Enums\RepairStatus;
use App\Enums\ServiceMode;
use App\Models\RepairJob;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RepairDispatch
{
    public static function manager(User $user): bool
    {
        return $user->is_active && $user->hasAnyRole(['super_admin', 'admin', 'store_manager']);
    }

    public static function allowed(User $user): bool
    {
        return self::manager($user) || ($user->is_active && $user->hasAnyRole(['technician', 'pickup_agent']));
    }

    public static function nextDrop(): Carbon
    {
        $date = now()->startOfHour()->addHour();
        if ($date->hour >= 20) {
            $date->addDay()->startOfDay();
        }
        if (shop_is_closed_on($date)) {
            $date->addDay()->startOfDay();
        }

        return $date->hour < 9 ? $date->setTime(9, 0) : $date;
    }

    /** @return Collection<int,RepairJob> */
    public function sheet(string $day, ?User $user = null): Collection
    {
        if ($user) {
            abort_unless(self::allowed($user), 403);
        }

        return RepairJob::with(['timeSlot', 'user'])->where('service_mode', ServiceMode::PickupDrop)->whereNull('abandoned_at')
            ->when($user && ! self::manager($user), fn ($q) => $q->where('pickup_agent_id', $user?->id))
            ->where(fn ($q) => $q->where(fn ($q) => $q->whereIn('status', ['booked', 'technician_assigned'])->whereDate('slot_date', $day))
                ->orWhere(fn ($q) => $q->where('status', 'ready')->whereDate('drop_at', $day)))
            ->get()->sortBy(fn (RepairJob $job) => self::slot($job))->values();
    }

    public static function slot(RepairJob $job): string
    {
        return $job->status === RepairStatus::Ready ? ($job->drop_at?->format('H:i') ?? 'Unscheduled') : ($job->timeSlot?->label() ?? 'Unscheduled');
    }

    public function update(RepairJob $job, User $actor, array $data): void
    {
        DB::transaction(function () use ($job, $actor, $data) {
            $job = RepairJob::lockForUpdate()->findOrFail($job->id);
            abort_unless(self::allowed($actor) && $job->service_mode === ServiceMode::PickupDrop && ! $job->abandoned_at, 403);
            $drop = $job->status === RepairStatus::Ready;
            if (! $drop && ! in_array($job->status, [RepairStatus::Booked, RepairStatus::TechnicianAssigned], true)) {
                abort(409);
            }
            if ($data['action'] === 'assign') {
                abort_unless(self::manager($actor), 403);
                $agent = User::role(['pickup_agent', 'technician', 'store_manager', 'admin', 'super_admin'])->where('is_active', true)->findOrFail($data['agent']);
                $job->pickup_agent_id = $agent->id;
                if ($drop && ! $job->out_for_drop_at && ! empty($data['drop_at'])) {
                    $date = Carbon::parse($data['drop_at']);
                    if (shop_is_closed_on($date) || $date->hour < 9 || $date->hour >= 20 || $date->lt(today())) {
                        throw ValidationException::withMessages(['drop_at' => 'Choose a current or future working slot.']);
                    }
                    $job->drop_at = $date;
                }
                $job->save();
                activity()->causedBy($actor)->performedOn($job)->withProperties(['agent' => $agent->id, 'drop_at' => $job->drop_at])->log('Repair run assigned');

                return;
            }
            abort_unless($job->pickup_agent_id && (self::manager($actor) || $job->pickup_agent_id === $actor->id), 403);
            if (! $drop && $data['action'] === 'pickup') {
                if (! $job->intakes()->where('stage', 'intake')->exists()) {
                    throw ValidationException::withMessages(['intake' => 'Record the device intake first.']);
                }
                if ($job->status !== RepairStatus::TechnicianAssigned) {
                    throw ValidationException::withMessages(['technician' => 'Assign a technician in Repair jobs before confirming pickup.']);
                }
                app(RepairService::class)->transition($job, RepairStatus::PickedUp, $actor);

                return;
            }
            abort_unless($drop && $job->drop_at?->isToday(), 409);
            if ($data['action'] === 'dispatch' && ! $job->out_for_drop_at) {
                $job->forceFill(['out_for_drop_at' => now()])->save();
                activity()->causedBy($actor)->performedOn($job)->log('Out for drop');
                app(NotificationService::class)->send('repair_out_for_drop', $job->user, ['code' => $job->code, 'track_url' => route('track.show', $job->code)]);

                return;
            }
            abort_unless($job->out_for_drop_at && $data['action'] === 'deliver', 409);
            app(RepairService::class)->deliver($job, $data['otp'] ?? '', $actor);
        });
    }
}
