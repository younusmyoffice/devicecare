<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiMessage extends Model
{
    protected $fillable = ['role', 'content', 'tool_calls', 'input_tokens', 'output_tokens', 'cache_read_tokens', 'cost_paise', 'latency_ms', 'model', 'stop_reason', 'feedback'];

    protected function casts(): array
    {
        return ['content' => 'array', 'tool_calls' => 'array'];
    }
}
