<?php

namespace Database\Factories;

use App\Models\RepairJob;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RepairJob>
 */
class RepairJobFactory extends Factory
{
    protected $model = RepairJob::class;

    public function definition(): array
    {
        return [
            'code' => 'RPR-'.fake()->unique()->numerify('######'),
            'user_id' => User::factory(),
            'status' => 'booked',
            'service_mode' => 'doorstep',
            'pincode' => '560038',
            'inspection_fee' => 0,
            'warranty_days' => 90,
            'address_snapshot' => [
                'name' => fake()->name(),
                'phone' => '9'.fake()->numerify('#########'),
                'line1' => fake()->streetAddress(),
                'pincode' => '560038',
            ],
            'device_details' => ['device' => 'Dell Latitude 5420', 'issue' => 'Screen flickers'],
        ];
    }

    public function assigned(): static
    {
        return $this->state(fn () => [
            'status' => 'technician_assigned',
            'technician_id' => User::factory(),
            'assigned_at' => now(),
        ]);
    }

    public function quoted(): static
    {
        return $this->state(fn () => [
            'status' => 'quote_sent',
            'diagnosis' => 'Display cable failure',
            'quote_amount' => 250000,
            'quote_sent_at' => now(),
            'approval_token' => fake()->sha256(),
        ]);
    }

    public function inProgress(): static
    {
        return $this->state(fn () => ['status' => 'in_progress', 'quote_amount' => 250000, 'approved_at' => now()]);
    }

    public function ready(): static
    {
        return $this->state(fn () => ['status' => 'ready', 'quote_amount' => 250000, 'approved_at' => now()]);
    }

    public function delivered(): static
    {
        return $this->state(fn () => ['status' => 'delivered', 'payment_status' => 'paid', 'warranty_until' => now()->addDays(90), 'completed_at' => now()]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => ['status' => 'cancelled', 'cancelled_reason' => 'Customer changed their mind']);
    }
}
