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
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'reference_number' => fake()->unique()->bothify('ORD-########'),
            'total_amount' => 200,
            'status' => 'pending',
            'mobile_number' => fake()->numerify('09#########'),
            'shipping_address' => fake()->address(),
            'payment_status' => 'pending',
            'stripe_session_id' => 'cs_test_' . fake()->unique()->numerify('########'),
        ];
    }
}
