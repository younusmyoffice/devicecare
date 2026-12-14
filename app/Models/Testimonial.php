<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property bool $is_featured
 * @property bool $is_active
 */
class Testimonial extends Model
{
    protected $fillable = ['name', 'city', 'service', 'rating', 'comment', 'avatar_path', 'is_featured', 'is_active'];

    protected function casts(): array
    {
        return ['is_featured' => 'boolean', 'is_active' => 'boolean', 'rating' => 'integer'];
    }

    public function scopeVisible($query)
    {
        return $query->where('is_active', true)->when(repair_only(), fn ($q) => $q->where('service', 'like', '%repair%')->where('comment', 'not like', '%doorstep%'));
    }
}
