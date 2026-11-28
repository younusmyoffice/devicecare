<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        $price = fake()->numberBetween(15_000, 120_000) * 100;

        return [
            'slug' => 'laptop-'.fake()->unique()->numerify('######'),
            'title' => fake()->randomElement(['Dell Latitude', 'HP EliteBook', 'Lenovo ThinkPad', 'Apple MacBook Air']).' '.fake()->numerify('####'),
            'condition_type' => 'refurbished',
            'grade' => 'a',
            'cpu' => 'Intel Core i5',
            'generation' => '11th Gen',
            'ram' => '8GB',
            'storage' => '256GB',
            'storage_type' => 'SSD',
            'screen_size' => '14 inch',
            'battery_health' => 88,
            'price' => $price,
            'mrp' => (int) round($price * 1.4),
            'stock_qty' => 3,
            'warranty_months' => 6,
            'is_active' => true,
            'is_featured' => false,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }

    public function soldOut(): static
    {
        return $this->state(fn () => ['stock_qty' => 0]);
    }

    public function secondHand(): static
    {
        return $this->state(fn () => ['condition_type' => 'second_hand', 'grade' => 'b']);
    }

    public function openBox(): static
    {
        return $this->state(fn () => ['condition_type' => 'open_box', 'grade' => 'a_plus']);
    }

    public function featured(): static
    {
        return $this->state(fn () => ['is_featured' => true]);
    }
}
