<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property-read RepairJob|null $repairJob
 * @property-read Service|null $service
 */
class RepairJobService extends Model
{
    protected $fillable = ['repair_job_id', 'service_id', 'name', 'price'];

    protected function casts(): array
    {
        return ['price' => 'integer'];
    }

    /** @return BelongsTo<RepairJob, $this> */
    public function repairJob(): BelongsTo
    {
        return $this->belongsTo(RepairJob::class);
    }

    /** @return BelongsTo<Service, $this> */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }
}
