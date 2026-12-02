<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property Carbon|null $resolved_at
 * @property Carbon|null $first_response_at
 */
class Ticket extends Model
{
    protected $fillable = ['code', 'user_id', 'subject', 'channel', 'status', 'priority', 'category', 'assigned_to', 'contact_email', 'contact_phone', 'first_response_due_at', 'resolution_due_at', 'first_response_at', 'resolved_at', 'breached_at', 'csat'];

    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime', 'first_response_at' => 'datetime',
            'first_response_due_at' => 'datetime', 'resolution_due_at' => 'datetime',
            'breached_at' => 'datetime', 'csat' => 'integer',
        ];
    }

    /** @return HasMany<TicketMessage, $this> */
    public function messages(): HasMany
    {
        return $this->hasMany(TicketMessage::class);
    }
}
