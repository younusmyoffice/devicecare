<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        $subtotal = fake()->numberBetween(15_000, 90_000) * 100;
        $tax = (int) round($subtotal * 18 / 118);

        return [
            'code' => 'ORD-'.fake()->unique()->numerify('######'),
            'user_id' => User::factory(),
            'status' => 'placed',
            'payment_status' => 'pending',
            'payment_method' => 'cod',
            'subtotal' => $subtotal,
            'discount' => 0,
            'shipping' => 0,
            'tax' => $tax,
            'total' => $subtotal,
            'customer_name' => fake()->name(),
            'customer_phone' => '9'.fake()->numerify('#########'),
            'shipping_address' => [
                'name' => fake()->name(),
                'phone' => '9'.fake()->numerify('#########'),
                'line1' => fake()->streetAddress(),
                'pincode' => '560038',
                'city' => 'Bengaluru',
            ],
        ];
    }

    public function paid(): static
    {
        return $this->state(fn () => ['payment_status' => 'paid', 'paid_at' => now(), 'payment_method' => 'razorpay']);
    }

    public function shipped(): static
    {
        return $this->state(fn () => [
            'status' => 'shipped',
            'payment_status' => 'paid',
            'courier' => 'Delhivery',
            'tracking_no' => 'AWB'.fake()->numerify('########'),
            'shipped_at' => now(),
        ]);
    }

    public function delivered(): static
    {
        return $this->state(fn () => [
            'status' => 'delivered',
            'payment_status' => 'paid',
            'delivered_at' => now(),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => ['status' => 'cancelled', 'cancelled_at' => now()]);
    }
}
