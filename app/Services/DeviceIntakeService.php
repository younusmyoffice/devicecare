<?php

namespace App\Services;

use App\Mail\RepairJobCardMail;
use App\Models\DeviceIntake;
use App\Models\RepairJob;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

/**
 * Writes the custody record. The record is evidence of what the shop received
 * or returned, so it is append-only for staff: a second record for the same
 * stage is refused, and only an admin can correct one, with an audit entry.
 */
class DeviceIntakeService
{
    public static function canRecord(RepairJob $job, User $actor): bool
    {
        return $actor->is_active && ($actor->hasAnyRole(['super_admin', 'admin', 'store_manager'])
            || ($actor->hasRole('technician') && $job->technician_id === $actor->id)
            || ($actor->hasRole('pickup_agent') && $job->pickup_agent_id === $actor->id));
    }

    /** @param array<string, mixed> $data */
    public function record(RepairJob $job, string $stage, array $data, User $actor): DeviceIntake
    {
        $this->assertStage($stage);
        abort_unless(self::canRecord($job, $actor), 403);

        return DB::transaction(function () use ($job, $stage, $data, $actor) {
            $job = RepairJob::lockForUpdate()->findOrFail($job->id);
            abort_unless(self::canRecord($job, $actor), 403);
            if ($job->intakes()->where('stage', $stage)->exists()) {
                throw ValidationException::withMessages([
                    'stage' => 'This '.$stage.' record already exists. Ask an admin to correct it.',
                ]);
            }

            $payload = $this->validated($data, $job, $stage);

            $intake = $job->intakes()->create([
                'stage' => $stage,
                ...$payload,
                'recorded_by' => $actor->id,
                'recorded_at' => now(),
            ]);

            activity()->causedBy($actor)->performedOn($job)->withProperties([
                'stage' => $stage,
                'estimated_value' => $intake->estimated_value,
                'photos' => count($intake->photos ?? []),
            ])->log($intake->stageLabel().' recorded');

            if ($stage === DeviceIntake::STAGE_INTAKE) {
                $this->emailJobCard($job->fresh());
            }

            return $intake;
        });
    }

    /** @param array<string, mixed> $data */
    public function correct(DeviceIntake $intake, array $data, User $actor): DeviceIntake
    {
        if (! $actor->hasAnyRole(['super_admin', 'admin'])) {
            throw ValidationException::withMessages(['stage' => 'Only an admin may change a recorded intake.']);
        }

        $before = $intake->only(['condition_notes', 'visible_damage', 'accessories', 'serial_number', 'estimated_value', 'photos']);

        $intake->update($this->validated($data, $intake->repairJob, $intake->stage, $intake->photos ?? []));

        activity()->causedBy($actor)->performedOn($intake->repairJob)->withProperties([
            'stage' => $intake->stage,
            'before' => $before,
            'after' => $intake->only(['condition_notes', 'visible_damage', 'accessories', 'serial_number', 'estimated_value', 'photos']),
        ])->log($intake->stageLabel().' corrected by admin');

        return $intake->fresh();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function validated(array $data, RepairJob $job, string $stage, array $existing = []): array
    {
        $accessories = $data['accessories'] ?? [];
        if (is_string($accessories)) {
            $accessories = array_values(array_filter(array_map('trim', explode(',', $accessories))));
        }

        $required = $stage === DeviceIntake::STAGE_INTAKE ? 'required' : 'nullable';
        $data['photos'] ??= [];
        validator($data, [
            'condition_notes' => 'required|string|max:2000',
            'estimated_value' => 'required|numeric|min:1|max:10000000|decimal:0,2',
            'serial_number' => [$required, 'string', 'max:120'],
            'visible_damage' => [$required, 'string', 'max:1000'],
            'accessories' => [$required],
            'photos' => ['array', 'min:'.max(0, 2 - count($existing)), 'max:'.max(0, 8 - count($existing))],
            'photos.*' => 'required|image|mimes:jpeg,jpg,png,webp|max:5120|dimensions:max_width=6000,max_height=6000',
        ])->validate();
        $photos = $existing;
        foreach ($data['photos'] as $photo) {
            $path = $photo->store('device-intakes/'.$job->getKey(), 'local');
            if (! $path) {
                throw ValidationException::withMessages(['photos' => 'Could not store an intake photo.']);
            }
            $photos[] = $path;
        }

        return [
            'condition_notes' => trim((string) $data['condition_notes']),
            'visible_damage' => trim((string) ($data['visible_damage'] ?? '')) ?: null,
            'accessories' => $accessories,
            'serial_number' => trim((string) ($data['serial_number'] ?? '')) ?: null,
            'estimated_value' => (int) round(((float) $data['estimated_value']) * 100),
            'photos' => $photos,
        ];
    }

    protected function emailJobCard(RepairJob $job): void
    {
        $email = $job->user?->email ?? $job->address_snapshot['email'] ?? null;
        if (! $email) {
            return;
        }

        Mail::to($email)->send(new RepairJobCardMail($job->load('intakes')));
    }

    protected function assertStage(string $stage): void
    {
        if (! in_array($stage, [DeviceIntake::STAGE_INTAKE, DeviceIntake::STAGE_HANDOVER], true)) {
            throw ValidationException::withMessages(['stage' => 'Unknown intake stage.']);
        }
    }
}
