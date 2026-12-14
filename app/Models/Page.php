<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    protected $fillable = ['slug', 'title', 'excerpt', 'body', 'meta_title', 'meta_description', 'is_published', 'needs_legal_review'];

    protected function casts(): array
    {
        return ['is_published' => 'boolean', 'needs_legal_review' => 'boolean'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function scopeVisible($query)
    {
        return $query->where('is_published', true)
            ->when(! feature_enabled('buyback'), fn ($q) => $q->where('slug', '!=', 'buyback-terms'))
            ->when(! feature_enabled('scrap'), fn ($q) => $q->where('slug', '!=', 'ewaste-policy'));
    }
}
