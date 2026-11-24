<?php

namespace App\Livewire\Shop;

use App\Enums\ProductCondition;
use App\Enums\ProductGrade;
use App\Models\Brand;
use App\Models\Product;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class ProductBrowser extends Component
{
    use WithPagination;

    #[Url]
    public string $q = '';

    #[Url]
    public string $brand = '';

    #[Url]
    public string $condition = '';

    #[Url]
    public string $grade = '';

    #[Url]
    public string $ram = '';

    #[Url]
    public string $storage = '';

    #[Url]
    public string $cpu = '';

    #[Url]
    public string $usage = '';

    #[Url]
    public ?int $maxPrice = null;

    #[Url]
    public string $sort = 'recommended';

    #[Url]
    public bool $inStock = false;

    public function updated(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['q', 'brand', 'condition', 'grade', 'ram', 'storage', 'cpu', 'usage', 'maxPrice', 'inStock']);
        $this->sort = 'recommended';
        $this->resetPage();
    }

    public function render()
    {
        $query = Product::query()->active()->with('brand');

        if (trim($this->q) !== '') {
            $term = '%'.trim($this->q).'%';
            $query->where(function ($inner) use ($term) {
                $inner->where('title', 'like', $term)
                    ->orWhere('sku', 'like', $term)
                    ->orWhere('cpu', 'like', $term)
                    ->orWhere('ram', 'like', $term)
                    ->orWhere('storage', 'like', $term)
                    ->orWhereHas('brand', fn ($brand) => $brand->where('name', 'like', $term));
            });
        }
        if ($this->brand) {
            $query->whereHas('brand', fn ($q) => $q->where('slug', $this->brand));
        }
        if ($this->condition) {
            $query->where('condition_type', $this->condition);
        }
        if ($this->grade) {
            $query->where('grade', $this->grade);
        }
        if ($this->ram) {
            $query->where('ram', $this->ram);
        }
        if ($this->storage) {
            $query->where('storage', 'like', '%'.$this->storage.'%');
        }
        if ($this->cpu) {
            $query->where('cpu', 'like', '%'.$this->cpu.'%');
        }
        if ($this->usage) {
            $query->whereJsonContains('usage_tags', $this->usage);
        }
        if ($this->maxPrice) {
            $query->where('price', '<=', $this->maxPrice * 100);
        }
        if ($this->inStock) {
            $query->where('stock_qty', '>', 0);
        }

        $query = match ($this->sort) {
            'price_asc' => $query->orderBy('price'),
            'price_desc' => $query->orderByDesc('price'),
            'battery' => $query->orderByDesc('battery_health'),
            'newest' => $query->latest(),
            default => $query->orderByDesc('is_featured')->orderByDesc('stock_qty')->latest(),
        };

        $products = $query->paginate(12);

        return view('livewire.shop.product-browser', [
            'products' => $products,
            'brands' => Brand::active()->orderBy('name')->get(),
            'conditions' => ProductCondition::cases(),
            'grades' => ProductGrade::cases(),
            'rams' => Product::active()->distinct()->orderBy('ram')->pluck('ram')->filter()->values(),
            'storages' => Product::active()->distinct()->orderBy('storage')->pluck('storage')->filter()->values(),
            'cpus' => Product::active()->distinct()->orderBy('cpu')->pluck('cpu')->filter()->values(),
            'maxAvailable' => (int) (Product::active()->max('price') / 100),
        ]);
    }
}
