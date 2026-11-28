<?php

namespace Database\Factories;

use App\Models\BuybackRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BuybackRequest>
 */
class BuybackRequestFactory extends Factory
{
    protected $model = BuybackRequest::class;

    public function definition(): array
    {
        return [
            'code' => 'BB-'.fake()->unique()->numerify('######'),
            'user_id' => User::factory(),
            'status' => 'requested',
            'estimated_price' => 900000,
            'seller_name' => fake()->name(),
            'seller_phone' => '9'.fake()->numerify('#########'),
            'seller_email' => fake()->unique()->safeEmail(),
            'pincode' => '560038',
            'answers' => ['screen' => 'good', 'battery' => 'fair'],
            'address_snapshot' => [
                'name' => fake()->name(),
                'phone' => '9'.fake()->numerify('#########'),
                'line1' => fake()->streetAddress(),
                'pincode' => '560038',
            ],
        ];
    }

    public function inspected(): static
    {
        return $this->state(fn () => [
            'status' => 'inspected',
            'agent_id' => User::factory(),
            'inspection_notes' => 'Minor scratches on the lid.',
            'inspection_checklist' => ['screen' => true, 'keyboard' => true],
        ]);
    }

    public function accepted(): static
    {
        return $this->state(fn () => [
            'status' => 'accepted',
            'final_price' => 850000,
            'accepted_at' => now(),
        ]);
    }

    public function paid(): static
    {
        return $this->state(fn () => [
            'status' => 'paid',
            'final_price' => 850000,
            'payout_method' => 'upi',
            'paid_at' => now(),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => ['status' => 'cancelled']);
    }
}
