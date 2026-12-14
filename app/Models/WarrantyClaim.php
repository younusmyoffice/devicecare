<?php

namespace App\Models;

use App\Enums\WarrantyClaimStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property WarrantyClaimStatus $status
 * @property-read RepairJob|null $repairJob
 */
class WarrantyClaim extends Model
{
    protected $fillable = ['repair_job_id', 'user_id', 'issue', 'status', 'resolution', 'uncertain_offer'];

    protected function casts(): array
    {
        return ['status' => WarrantyClaimStatus::class];
    }

    /** @return BelongsTo<RepairJob, $this> */
    public function repairJob(): BelongsTo
    {
        return $this->belongsTo(RepairJob::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
