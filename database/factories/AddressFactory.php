<?php

namespace Database\Factories;

use App\Models\Address;
use App\Models\City;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Address>
 */
class AddressFactory extends Factory
{
    protected $model = Address::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'label' => 'Home',
            'name' => fake()->name(),
            'phone' => '9'.fake()->numerify('#########'),
            'line1' => fake()->streetAddress(),
            'line2' => 'Near '.fake()->streetName(),
            'city_id' => City::query()->value('id'),
            'pincode' => '560038',
            'is_default' => false,
        ];
    }

    public function default(): static
    {
        return $this->state(fn () => ['is_default' => true]);
    }

    public function office(): static
    {
        return $this->state(fn () => ['label' => 'Office']);
    }
}
