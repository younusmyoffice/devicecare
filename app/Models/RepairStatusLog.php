<?php

namespace App\Models;

use App\Enums\RepairStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property RepairStatus $status
 * @property-read RepairJob|null $repairJob
 * @property-read User|null $changedBy
 */
class RepairStatusLog extends Model
{
    protected $fillable = ['repair_job_id', 'status', 'note', 'changed_by'];

    protected function casts(): array
    {
        return ['status' => RepairStatus::class];
    }

    /** @return BelongsTo<RepairJob, $this> */
    public function repairJob(): BelongsTo
    {
        return $this->belongsTo(RepairJob::class);
    }

    /** @return BelongsTo<User, $this> */
    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
