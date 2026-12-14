<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property-read PostCategory|null $category
 * @property-read User|null $author
 * @property bool $is_published
 */
class Post extends Model
{
    protected $fillable = ['slug', 'title', 'post_category_id', 'author_id', 'excerpt', 'body', 'image_path', 'is_published', 'published_at', 'meta_title', 'meta_description', 'views'];

    protected function casts(): array
    {
        return ['is_published' => 'boolean', 'published_at' => 'datetime'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** @return BelongsTo<PostCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(PostCategory::class, 'post_category_id');
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function scopePublished($query)
    {
        return $query->where('is_published', true)->where('published_at', '<=', now())
            ->when(repair_only(), fn ($q) => $q->whereHas('category', fn ($cat) => $cat->where('slug', 'repair-guides')));
    }
}
