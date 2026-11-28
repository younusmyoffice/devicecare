<?php

namespace Database\Factories;

use App\Models\Coupon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Coupon>
 */
class CouponFactory extends Factory
{
    protected $model = Coupon::class;

    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->bothify('SAVE##??')),
            'type' => 'percent',
            'value' => 10,
            'min_order' => 0,
            'is_active' => true,
            'used_count' => 0,
        ];
    }

    public function fixed(): static
    {
        return $this->state(fn () => ['type' => 'fixed', 'value' => 50000]);
    }

    public function expired(): static
    {
        return $this->state(fn () => ['valid_from' => now()->subMonth(), 'valid_to' => now()->subDay()]);
    }

    public function exhausted(): static
    {
        return $this->state(fn () => ['usage_limit' => 1, 'used_count' => 1]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
