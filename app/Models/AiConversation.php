<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property Carbon|null $verified_until
 */
class AiConversation extends Model
{
    protected $hidden = ['reply_email', 'session_id', 'verified_phone_hash'];

    protected $fillable = ['user_id', 'session_id', 'channel', 'locale'];

    protected static function booted(): void
    {
        static::creating(function (self $conversation) {
            $conversation->uuid ??= (string) Str::uuid();
        });
    }

    protected function casts(): array
    {
        return ['verified_until' => 'datetime', 'staff_chat' => 'boolean', 'waiting_at' => 'datetime', 'reply_email' => 'encrypted'];
    }

    /** @return HasMany<AiMessage, $this> */
    public function messages(): HasMany
    {
        return $this->hasMany(AiMessage::class, 'conversation_id');
    }
}
