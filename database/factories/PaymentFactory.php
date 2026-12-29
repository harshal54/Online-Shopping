<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'user_id' => User::factory(),
            'payment_method' => 'razorpay',
            'transaction_id' => 'pay_'.fake()->unique()->bothify('????????######'),
            'razorpay_order_id' => 'order_'.fake()->bothify('????????######'),
            'razorpay_payment_id' => 'pay_'.fake()->bothify('????????######'),
            'razorpay_signature' => hash('sha256', fake()->uuid()),
            'amount' => 2999.00,
            'currency' => 'INR',
            'status' => Payment::STATUS_PAID,
            'gateway_response' => ['status' => 'captured'],
            'paid_at' => now(),
        ];
    }
}
