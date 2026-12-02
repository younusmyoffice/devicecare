<?php

namespace App\Services;

use App\Enums\ProductCondition;
use App\Enums\ProductGrade;
use App\Models\Brand;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductCatalog
{
    public function browse(Request $request): array
    {
        $filters = [];
        foreach (['q', 'brand', 'condition', 'grade', 'ram', 'storage', 'cpu', 'usage', 'sort'] as $key) {
            $value = $request->input($key);
            $filters[$key] = is_string($value) ? $value : '';
        }
        $filters['maxPrice'] = max(0, $request->integer('maxPrice', $request->integer('max_price')));
        $filters['inStock'] = $request->boolean('inStock');

        $query = Product::query()->active()->with('brand');

        if (trim($filters['q']) !== '') {
            $term = '%'.trim($filters['q']).'%';
            $query->where(function ($inner) use ($term) {
                $inner->where('title', 'like', $term)
                    ->orWhere('sku', 'like', $term)
                    ->orWhere('cpu', 'like', $term)
                    ->orWhere('ram', 'like', $term)
                    ->orWhere('storage', 'like', $term)
                    ->orWhereHas('brand', fn ($brand) => $brand->where('name', 'like', $term));
            });
        }
        if ($filters['brand']) {
            $query->whereHas('brand', fn ($q) => $q->where('slug', $filters['brand']));
        }
        if ($filters['condition']) {
            $query->where('condition_type', $filters['condition']);
        }
        if ($filters['grade']) {
            $query->where('grade', $filters['grade']);
        }
        if ($filters['ram']) {
            $query->where('ram', $filters['ram']);
        }
        if ($filters['storage']) {
            $query->where('storage', 'like', '%'.$filters['storage'].'%');
        }
        if ($filters['cpu']) {
            $query->where('cpu', 'like', '%'.$filters['cpu'].'%');
        }
        if ($filters['usage']) {
            $query->whereJsonContains('usage_tags', $filters['usage']);
        }
        if ($filters['maxPrice']) {
            $query->where('price', '<=', $filters['maxPrice'] * 100);
        }
        if ($filters['inStock']) {
            $query->where('stock_qty', '>', 0);
        }

        $query = match ($filters['sort']) {
            'price_asc' => $query->orderBy('price'),
            'price_desc' => $query->orderByDesc('price'),
            'battery' => $query->orderByDesc('battery_health'),
            'newest' => $query->latest(),
            default => $query->orderByDesc('is_featured')->orderByDesc('stock_qty')->latest(),
        };

        $products = $query->paginate(12)->withQueryString();

        return [
            'filters' => $filters,
            'maxPrice' => $filters['maxPrice'],
            'products' => $products,
            'brands' => Brand::active()->orderBy('name')->get(),
            'conditions' => ProductCondition::cases(),
            'grades' => ProductGrade::cases(),
            'rams' => Product::active()->distinct()->orderBy('ram')->pluck('ram')->filter()->values(),
            'storages' => Product::active()->distinct()->orderBy('storage')->pluck('storage')->filter()->values(),
            'maxAvailable' => (int) (Product::active()->max('price') / 100),
        ];
    }
}
