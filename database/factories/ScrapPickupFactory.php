<?php

namespace Database\Factories;

use App\Models\ScrapPickup;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ScrapPickup>
 */
class ScrapPickupFactory extends Factory
{
    protected $model = ScrapPickup::class;

    public function definition(): array
    {
        return [
            'code' => 'SCR-'.fake()->unique()->numerify('######'),
            'user_id' => User::factory(),
            'type' => 'household',
            'pincode' => '560038',
            'status' => 'requested',
            'estimated_amount' => 50000,
            'customer_name' => fake()->name(),
            'customer_phone' => '9'.fake()->numerify('#########'),
            'address_snapshot' => [
                'name' => fake()->name(),
                'phone' => '9'.fake()->numerify('#########'),
                'line1' => fake()->streetAddress(),
                'pincode' => '560038',
            ],
        ];
    }

    public function scheduled(): static
    {
        return $this->state(fn () => [
            'status' => 'scheduled',
            'slot_date' => now()->addDay()->toDateString(),
        ]);
    }

    public function collected(): static
    {
        return $this->state(fn () => [
            'status' => 'collected',
            'agent_id' => User::factory(),
            'weight_total' => 12.5,
            'final_amount' => 62000,
        ]);
    }

    public function paid(): static
    {
        return $this->state(fn () => [
            'status' => 'paid',
            'final_amount' => 62000,
            'payout_method' => 'upi',
            'paid_at' => now(),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => ['status' => 'cancelled']);
    }
}
