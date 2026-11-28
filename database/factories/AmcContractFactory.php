<?php

namespace Database\Factories;

use App\Models\AmcContract;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AmcContract>
 */
class AmcContractFactory extends Factory
{
    protected $model = AmcContract::class;

    public function definition(): array
    {
        return [
            'code' => 'AMC-'.fake()->unique()->numerify('######'),
            'user_id' => User::factory(),
            'company_name' => fake()->company(),
            'devices_count' => 5,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addYear()->toDateString(),
            'amount' => 1_200_000,
            'status' => 'draft',
        ];
    }

    public function active(): static
    {
        return $this->state(fn () => ['status' => 'active']);
    }

    public function expired(): static
    {
        return $this->state(fn () => [
            'status' => 'expired',
            'start_date' => now()->subYear()->toDateString(),
            'end_date' => now()->subDay()->toDateString(),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => ['status' => 'cancelled']);
    }
}
