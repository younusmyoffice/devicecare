<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Faq extends Model
{
    protected $fillable = ['question', 'answer', 'category', 'page', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function scopeVisible($query)
    {
        return $query->where('is_active', true)->when(repair_only(), fn ($q) => $q->whereIn('category', ['repair', 'general']));
    }
}
