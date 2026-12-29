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
        $subtotal = (float) fake()->randomElement([2499, 2999, 5498, 6498, 9497]);

        return [
            'user_id' => User::factory(),
            'order_number' => 'ORD'.fake()->unique()->numerify('######'),
            'subtotal' => $subtotal,
            'discount' => 0.00,
            'shipping_amount' => 0.00,
            'total_amount' => $subtotal,
            'currency' => 'INR',
            'payment_status' => Order::PAYMENT_PAID,
            'order_status' => Order::STATUS_PROCESSING,
            'shipping_name' => fake()->name(),
            'shipping_phone' => fake()->numerify('98########'),
            'shipping_address' => fake()->streetAddress(),
            'shipping_city' => fake()->randomElement(['Mumbai', 'Bengaluru', 'Delhi', 'Pune', 'Hyderabad']),
            'shipping_state' => fake()->randomElement(['Maharashtra', 'Karnataka', 'Delhi', 'Telangana']),
            'shipping_country' => 'India',
            'shipping_pincode' => fake()->numerify('4000##'),
            'placed_at' => now(),
        ];
    }
}
