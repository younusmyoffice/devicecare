<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotificationTemplate extends Model
{
    protected $fillable = ['key', 'channel', 'subject', 'body', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function render(array $data): array
    {
        $replace = fn (string $text) => preg_replace_callback('/\{\{\s*(\w+)\s*\}\}/', fn ($m) => (string) ($data[$m[1]] ?? ''), $text);

        return [
            'subject' => $replace((string) $this->subject),
            'body' => $replace($this->body),
        ];
    }
}
