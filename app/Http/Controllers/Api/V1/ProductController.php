<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'brand' => ['nullable', 'string', 'max:60'],
            'condition' => ['nullable', 'string', 'in:refurbished,second_hand,open_box'],
            'grade' => ['nullable', 'string', 'max:5'],
            'min_price' => ['nullable', 'integer', 'min:0'],
            'max_price' => ['nullable', 'integer', 'min:0'],
            'cpu' => ['nullable', 'string', 'max:40'],
            'ram' => ['nullable', 'string', 'max:20'],
            'storage' => ['nullable', 'string', 'max:20'],
            'q' => ['nullable', 'string', 'max:80'],
            'sort' => ['nullable', 'string', 'in:price_asc,price_desc,newest,popular'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $products = Product::active()
            ->inStock()
            ->with(['brand:id,name,slug', 'deviceModel:id,name,category_id,brand_id'])
            ->when($data['brand'] ?? null, fn ($q, $brand) => $q->whereHas('brand', fn ($b) => $b->where('slug', $brand)))
            ->when($data['condition'] ?? null, fn ($q, $condition) => $q->where('condition_type', $condition))
            ->when($data['grade'] ?? null, fn ($q, $grade) => $q->where('grade', $grade))
            ->when($data['min_price'] ?? null, fn ($q, $min) => $q->where('price', '>=', $min))
            ->when($data['max_price'] ?? null, fn ($q, $max) => $q->where('price', '<=', $max))
            ->when($data['cpu'] ?? null, fn ($q, $cpu) => $q->where('cpu', 'like', "%{$cpu}%"))
            ->when($data['ram'] ?? null, fn ($q, $ram) => $q->where('ram', 'like', "%{$ram}%"))
            ->when($data['storage'] ?? null, fn ($q, $storage) => $q->where('storage', 'like', "%{$storage}%"))
            ->when($data['q'] ?? null, fn ($q, $term) => $q->where(fn ($w) => $w->where('title', 'like', "%{$term}%")->orWhere('cpu', 'like', "%{$term}%")))
            ->when(($data['sort'] ?? 'newest') === 'price_asc', fn ($q) => $q->orderBy('price'))
            ->when(($data['sort'] ?? 'newest') === 'price_desc', fn ($q) => $q->orderByDesc('price'))
            ->when(($data['sort'] ?? 'newest') === 'popular', fn ($q) => $q->orderByDesc('is_featured')->orderByDesc('id'))
            ->when(($data['sort'] ?? 'newest') === 'newest', fn ($q) => $q->latest('id'))
            ->paginate($data['per_page'] ?? 20);

        return ProductResource::collection($products);
    }

    public function show(string $slug): ProductResource
    {
        $product = Cache::remember('api.product.'.$slug, now()->addMinutes(10), fn () => Product::active()
            ->with(['brand', 'deviceModel'])
            ->where('slug', $slug)
            ->firstOrFail());

        return new ProductResource($product);
    }
}
