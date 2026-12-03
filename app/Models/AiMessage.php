<?php

namespace App\Models;

use App\Services\SupportPrivacy;
use Illuminate\Database\Eloquent\Model;

class AiMessage extends Model
{
    protected $fillable = ['role', 'content', 'tool_calls', 'input_tokens', 'output_tokens', 'cache_read_tokens', 'cost_paise', 'latency_ms', 'model', 'stop_reason', 'feedback'];

    protected static function booted(): void
    {
        static::saving(function (self $message) {
            if ($message->isDirty('content')) {
                $message->analytics_text = is_string($message->content) ? SupportPrivacy::mask($message->content) : null;
            }
        });
    }

    protected function casts(): array
    {
        return ['content' => 'array', 'tool_calls' => 'array'];
    }
}
