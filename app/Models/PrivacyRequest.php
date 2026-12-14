<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A DPDP Act request: correction, consent withdrawal, nomination, export or
 * deletion. Every case has a 30-day due date and a permanent trail.
 *
 * @property Carbon $due_at
 * @property Carbon|null $completed_at
 */
class PrivacyRequest extends Model
{
    public const TYPES = [
        'export' => 'Data export',
        'deletion' => 'Deletion',
        'correction' => 'Correction',
        'consent_withdrawal' => 'Consent withdrawal',
        'nomination' => 'Nomination',
    ];

    public const STATUSES = ['received', 'in_progress', 'completed', 'declined'];

    protected $fillable = [
        'reference', 'user_id', 'name', 'email', 'phone', 'type', 'payload', 'status',
        'channel', 'ip', 'due_at', 'completed_at', 'outcome', 'handled_by',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'due_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function isOverdue(): bool
    {
        return $this->completed_at === null && $this->due_at->isPast();
    }
}
