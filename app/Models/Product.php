<?php

namespace App\Models;

use App\Enums\ProductCondition;
use App\Enums\ProductGrade;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Laravel\Scout\Searchable;

/**
 * @property-read Brand|null $brand
 * @property-read DeviceModel|null $deviceModel
 * @property-read Collection<int, ProductUnit> $units
 * @property-read Collection<int, Review> $reviews
 * @property ProductCondition $condition_type
 * @property ProductGrade $grade
 * @property array $usage_tags
 * @property array $condition_report
 * @property array $photos
 * @property array $photo_alts
 * @property string|null $admin_note
 * @property int $price
 * @property int $mrp
 * @property int $stock_qty
 * @property int $battery_health
 * @property int $warranty_months
 * @property bool $is_active
 * @property bool $is_featured
 */
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    use Searchable;
    use SoftDeletes;

    protected $fillable = [
        'slug', 'title', 'brand_id', 'device_model_id', 'condition_type', 'grade', 'cpu', 'generation',
        'ram', 'storage', 'storage_type', 'screen_size', 'resolution', 'gpu', 'os', 'battery_health',
        'warranty_months', 'accessories', 'cosmetic_notes', 'description', 'usage_tags',
        'condition_report', 'photos', 'photo_alts', 'price', 'mrp', 'stock_qty', 'sku', 'is_active', 'is_featured',
        'seo_title', 'seo_description', 'admin_note',
    ];

    protected static function booted(): void
    {
        static::saving(function (Product $product): void {
            $photos = array_values($product->photos ?? []);

            if ($photos === []) {
                return;
            }

            $alts = $product->photo_alts ?? [];

            foreach ($photos as $index => $photo) {
                if (blank($alts[$photo] ?? null)) {
                    $alts[$photo] = trim(($product->title ?: 'Laptop').($index === 0 ? ' — product photo' : ' — photo '.($index + 1)));
                }
            }

            $product->photo_alts = array_intersect_key($alts, array_flip($photos));
        });
    }

    protected function casts(): array
    {
        return [
            'condition_type' => ProductCondition::class,
            'grade' => ProductGrade::class,
            'usage_tags' => 'array',
            'condition_report' => 'array',
            'photos' => 'array',
            'photo_alts' => 'array',
            'price' => 'integer',
            'mrp' => 'integer',
            'stock_qty' => 'integer',
            'battery_health' => 'integer',
            'warranty_months' => 'integer',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toSearchableArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'sku' => $this->sku,
            'brand' => $this->brand?->name,
            'condition' => $this->condition_type,
            'grade' => $this->grade,
            'price' => $this->price,
            'is_active' => (bool) $this->is_active,
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** @return BelongsTo<Brand, $this> */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /** @return BelongsTo<DeviceModel, $this> */
    public function deviceModel(): BelongsTo
    {
        return $this->belongsTo(DeviceModel::class, 'device_model_id');
    }

    /** @return HasMany<ProductUnit, $this> */
    public function units(): HasMany
    {
        return $this->hasMany(ProductUnit::class);
    }

    /** @return MorphMany<Review, $this> */
    public function reviews(): MorphMany
    {
        return $this->morphMany(Review::class, 'reviewable');
    }

    public function primaryPhoto(): ?string
    {
        return $this->photos[0] ?? null;
    }

    public function photoAlt(string $photo, int $index = 0): string
    {
        $alt = $this->photo_alts[$photo] ?? null;

        return filled($alt)
            ? $alt
            : trim(($this->title ?: 'Laptop').($index === 0 ? ' — product photo' : ' — photo '.($index + 1)));
    }

    public function discountPercent(): ?int
    {
        if (! $this->mrp || $this->mrp <= $this->price) {
            return null;
        }

        return (int) round((($this->mrp - $this->price) / $this->mrp) * 100);
    }

    public function isSourcePreview(): bool
    {
        return str_starts_with((string) $this->sku, 'SOURCE-')
            && (($this->condition_report['stock_status'] ?? null) === 'unknown'
                || ($this->condition_report['warranty_status'] ?? null) === 'unknown');
    }

    public function inStock(): bool
    {
        return ! $this->isSourcePreview() && $this->stock_qty > 0;
    }

    public function averageRating(): float
    {
        return round((float) ($this->reviews()->approved()->avg('rating') ?? 0), 1);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeInStock(Builder $query): Builder
    {
        return $query->where('stock_qty', '>', 0);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }
}
