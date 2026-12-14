<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * What the shop received at intake or handed back at delivery. The record is
 * the custody evidence and the agreed device value, so staff cannot change it
 * after it is saved. Only an admin may correct it, and every correction is logged.
 */
class DeviceIntake extends Model
{
    public const STAGE_INTAKE = 'intake';

    public const STAGE_HANDOVER = 'handover';

    protected $fillable = [
        'repair_job_id', 'stage', 'condition_notes', 'visible_damage', 'accessories',
        'serial_number', 'estimated_value', 'photos', 'recorded_by', 'recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'accessories' => 'array',
            'photos' => 'array',
            'estimated_value' => 'integer',
            'recorded_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<RepairJob, $this> */
    public function repairJob(): BelongsTo
    {
        return $this->belongsTo(RepairJob::class);
    }

    /** @return BelongsTo<User, $this> */
    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function isIntake(): bool
    {
        return $this->stage === self::STAGE_INTAKE;
    }

    public function stageLabel(): string
    {
        return $this->isIntake() ? 'Device intake' : 'Device handover';
    }

    /** @return list<string> */
    public function accessoriesList(): array
    {
        return array_values(array_filter(array_map('trim', $this->accessories ?? [])));
    }

    /** @return list<string> Absolute paths for DomPDF, which cannot read a disk URL. */
    public function photoPaths(): array
    {
        return array_values(array_filter(array_map(
            fn (string $path) => Storage::disk('local')->exists($path) ? Storage::disk('local')->path($path) : null,
            $this->photos ?? [],
        )));
    }
}
