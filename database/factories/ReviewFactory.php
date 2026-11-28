<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Review>
 */
class ReviewFactory extends Factory
{
    protected $model = Review::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'author_name' => fake()->name(),
            'reviewable_type' => Product::class,
            'reviewable_id' => Product::factory(),
            'rating' => 5,
            'title' => 'Works like new',
            'comment' => 'Battery, screen and keyboard all in great shape.',
            'is_approved' => false,
        ];
    }

    public function approved(): static
    {
        return $this->state(fn () => ['is_approved' => true]);
    }
}
