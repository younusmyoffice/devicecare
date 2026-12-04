<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductReviews
{
    public function eligible(User $buyer, Product $product): bool
    {
        return $buyer->orders()->whereNotNull('delivered_at')->whereHas('items', fn ($items) => $items->where('product_id', $product->id))->exists()
            && ! $product->reviews()->where('user_id', $buyer->id)->exists();
    }

    public function submit(User $buyer, Product $product, array $data): Review
    {
        $fields = validator($data, [
            'rating' => 'required|integer|between:1,5', 'title' => 'nullable|string|max:120', 'comment' => 'nullable|string|max:2000',
        ])->validate();

        return DB::transaction(function () use ($buyer, $product, $fields) {
            $buyer = User::lockForUpdate()->findOrFail($buyer->id);
            if (! $this->eligible($buyer, $product)) {
                throw ValidationException::withMessages(['product' => 'You can review a delivered purchase once.']);
            }

            return $product->reviews()->create($fields + ['user_id' => $buyer->id, 'author_name' => $buyer->name, 'is_approved' => false]);
        });
    }
}
