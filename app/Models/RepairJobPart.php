<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property-read RepairJob|null $repairJob
 * @property-read Part|null $part
 * @property int $qty
 * @property int $cost
 */
class RepairJobPart extends Model
{
    protected $fillable = ['repair_job_id', 'part_id', 'qty', 'cost', 'price'];

    protected function casts(): array
    {
        return ['qty' => 'integer', 'cost' => 'integer', 'price' => 'integer'];
    }

    /** @return BelongsTo<RepairJob, $this> */
    public function repairJob(): BelongsTo
    {
        return $this->belongsTo(RepairJob::class);
    }

    /** @return BelongsTo<Part, $this> */
    public function part(): BelongsTo
    {
        return $this->belongsTo(Part::class);
    }
}
