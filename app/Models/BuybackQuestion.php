<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property-read Collection<int, BuybackQuestionOption> $options
 * @property-read DeviceCategory|null $category
 */
class BuybackQuestion extends Model
{
    protected $fillable = ['category_id', 'key', 'question', 'type', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** @return HasMany<BuybackQuestionOption, $this> */
    public function options(): HasMany
    {
        return $this->hasMany(BuybackQuestionOption::class)->orderBy('sort_order');
    }

    /** @return BelongsTo<DeviceCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(DeviceCategory::class, 'category_id');
    }
}
