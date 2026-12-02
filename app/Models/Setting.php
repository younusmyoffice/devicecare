<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['key', 'value', 'group', 'type'];

    public static function get(string $key, mixed $default = null): mixed
    {
        $attribute = 'devicecare.setting.'.$key;
        $attributes = request()->attributes;
        if (! $attributes->has($attribute)) {
            $attributes->set($attribute, cache()->rememberForever('setting.'.$key, fn () => static::where('key', $key)->value('value')));
        }
        $value = $attributes->get($attribute);

        if ($value === null) {
            return $default;
        }

        $decoded = json_decode($value, true);

        return json_last_error() === JSON_ERROR_NONE ? $decoded : $value;
    }

    public static function set(string $key, mixed $value, string $group = 'general', string $type = 'string'): void
    {
        static::updateOrCreate(['key' => $key], [
            'value' => is_scalar($value) || $value === null ? (string) $value : json_encode($value),
            'group' => $group,
            'type' => $type,
        ]);

        cache()->forget('setting.'.$key);
        request()->attributes->remove('devicecare.setting.'.$key);
    }
}
