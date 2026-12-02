<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TicketMessage extends Model
{
    protected $fillable = ['ticket_id', 'author_id', 'is_internal', 'body', 'attachments'];

    protected function casts(): array
    {
        return ['is_internal' => 'boolean', 'attachments' => 'array'];
    }
}
