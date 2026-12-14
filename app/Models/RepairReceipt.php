<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** @property-read RepairJob $job
 * @property-read User|null $staff
 */
class RepairReceipt extends Model
{
    protected $fillable = ['repair_job_id', 'staff_id', 'method', 'amount'];

    public function number(): string
    {
        return 'RCPT-'.str_pad((string) $this->id, 8, '0', STR_PAD_LEFT);
    }

    /** @return BelongsTo<RepairJob,$this> */
    public function job(): BelongsTo
    {
        return $this->belongsTo(RepairJob::class, 'repair_job_id')->withTrashed();
    }

    /** @return BelongsTo<User,$this> */
    public function staff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'staff_id')->withTrashed();
    }
}
