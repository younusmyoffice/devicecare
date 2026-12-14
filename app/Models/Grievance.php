<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A grievance under the DPDP Act. Staff must acknowledge within two working
 * days (Monday to Saturday) and resolve within 30 days.
 *
 * @property Carbon $due_acknowledge_at
 * @property Carbon $due_resolve_at
 * @property Carbon|null $acknowledged_at
 * @property Carbon|null $resolved_at
 */
class Grievance extends Model
{
    public const STATUSES = ['received', 'acknowledged', 'resolved', 'declined'];

    protected $fillable = [
        'reference', 'user_id', 'name', 'email', 'phone', 'subject', 'message', 'related_code',
        'status', 'acknowledged_at', 'resolved_at', 'due_acknowledge_at', 'due_resolve_at',
        'resolution', 'handled_by', 'ip',
    ];

    protected function casts(): array
    {
        return [
            'acknowledged_at' => 'datetime',
            'resolved_at' => 'datetime',
            'due_acknowledge_at' => 'datetime',
            'due_resolve_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isAcknowledgeOverdue(): bool
    {
        return $this->acknowledged_at === null && $this->due_acknowledge_at->isPast();
    }

    public function isResolveOverdue(): bool
    {
        return $this->resolved_at === null && $this->due_resolve_at->isPast();
    }
}
