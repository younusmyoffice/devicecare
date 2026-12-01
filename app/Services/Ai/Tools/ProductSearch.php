<?php

namespace App\Services\Ai\Tools;

use App\Models\AiConversation;
use App\Models\Product;
use App\Services\Ai\AssistantTool;

final class ProductSearch implements AssistantTool
{
    public function name(): string
    {
        return 'product_search';
    }

    public function description(): string
    {
        return 'Find active laptops by title or CPU and maximum budget in rupees. Use zero for any budget.';
    }

    public function rules(): array
    {
        return ['query' => 'present|string|max:100', 'budget_rupees' => 'required|integer|min:0|max:10000000'];
    }

    public function execute(AiConversation $conversation, array $input): array
    {
        $term = '%'.$input['query'].'%';
        $rows = Product::active()->where(fn ($q) => $q->where('title', 'like', $term)->orWhere('cpu', 'like', $term))
            ->when($input['budget_rupees'], fn ($q, $budget) => $q->where('price', '<=', $budget * 100))
            ->orderBy('price')->orderBy('id')->limit(8)->get();

        return ['products' => $rows->map(fn (Product $product) => [
            'title' => $product->title,
            'price_paise' => $product->price,
            'availability' => $product->isSourcePreview() ? 'unconfirmed' : ($product->inStock() ? 'in_stock' : 'out_of_stock'),
            'link' => route('laptops.show', $product),
        ])->all()];
    }
}
