<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Size;
use App\Models\User;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseFiveCheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_and_empty_cart_redirects_to_cart(): void
    {
        $this->get(route('checkout.index'))->assertRedirect(route('login'));

        $customer = User::factory()->create(['role' => 'customer', 'status' => 'active']);

        $this->actingAs($customer)
            ->get(route('checkout.index'))
            ->assertRedirect(route('cart.index'));
    }

    public function test_customer_can_place_cod_order_deducting_stock_and_saving_address(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'status' => 'active']);
        $category = Category::factory()->create();
        $size9 = Size::factory()->create(['name' => '9']);

        $product = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Nike Air Max 90',
            'price' => 4000,
            'sale_price' => 3000,
            'status' => 'active',
        ]);

        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'size_id' => $size9->id,
            'sku' => 'NAM90-9',
            'quantity' => 6,
            'reserved_quantity' => 0,
            'price' => 3000,
            'status' => 'active',
        ]);

        // Add 2 units to cart
        $this->actingAs($customer)->post(route('cart.add'), [
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity' => 2,
        ]);

        $response = $this->actingAs($customer)->post(route('checkout.store'), [
            'shipping_name' => 'Rahul Sharma',
            'shipping_phone' => '9876543210',
            'shipping_email' => 'rahul@example.com',
            'shipping_address' => 'Flat 402, MG Road',
            'shipping_city' => 'Mumbai',
            'shipping_state' => 'Maharashtra',
            'shipping_pincode' => '400001',
            'shipping_country' => 'India',
            'payment_method' => 'cod',
            'save_address' => '1',
        ]);

        $order = Order::query()->where('user_id', $customer->id)->first();
        $this->assertNotNull($order);

        $response->assertRedirect(route('checkout.confirmation', $order->order_number));

        $this->assertSame('confirmed', $order->order_status);
        $this->assertSame('pending', $order->payment_status);
        $this->assertEquals(6000.00, (float) $order->subtotal);
        $this->assertEquals(2000.00, (float) $order->discount);
        $this->assertEquals(6000.00, (float) $order->total_amount);

        // Stock decreased from 6 to 4
        $this->assertSame(4, $variant->fresh()->quantity);

        // Address saved in customer address book
        $this->assertDatabaseHas('addresses', [
            'user_id' => $customer->id,
            'full_name' => 'Rahul Sharma',
            'city' => 'Mumbai',
            'pincode' => '400001',
        ]);

        // Confirmation page renders
        $this->actingAs($customer)
            ->get(route('checkout.confirmation', $order->order_number))
            ->assertStatus(200)
            ->assertSee('Thank You for Your Order!')
            ->assertSee($order->order_number)
            ->assertSee('Nike Air Max 90');
    }

    public function test_razorpay_order_reserves_stock_and_verifies_hmac_signature_before_deducting_stock(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'status' => 'active']);
        $category = Category::factory()->create();
        $size8 = Size::factory()->create(['name' => '8']);

        $product = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Adidas Ultraboost',
            'price' => 5000,
            'sale_price' => 4500,
            'status' => 'active',
        ]);

        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'size_id' => $size8->id,
            'sku' => 'AUB-8',
            'quantity' => 5,
            'reserved_quantity' => 0,
            'price' => 4500,
            'status' => 'active',
        ]);

        // Add 2 units to cart
        $this->actingAs($customer)->post(route('cart.add'), [
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity' => 2,
        ]);

        // Place Razorpay order
        $response = $this->actingAs($customer)->post(route('checkout.store'), [
            'shipping_name' => 'Priya Patel',
            'shipping_phone' => '9811122233',
            'shipping_address' => '12 Park Street',
            'shipping_city' => 'Bengaluru',
            'shipping_state' => 'Karnataka',
            'shipping_pincode' => '560001',
            'payment_method' => 'razorpay',
        ]);

        $order = Order::query()->with('payment')->where('user_id', $customer->id)->firstOrFail();
        $response->assertRedirect(route('payment.checkout', $order->order_number));

        // Verify stock is reserved (quantity still 5, reserved_quantity is 2)
        $variant->refresh();
        $this->assertSame(5, $variant->quantity);
        $this->assertSame(2, $variant->reserved_quantity);
        $this->assertSame(3, $variant->availableQuantity());

        // Payment page renders
        $this->actingAs($customer)
            ->get(route('payment.checkout', $order->order_number))
            ->assertStatus(200)
            ->assertSee($order->order_number);

        /** @var PaymentService $paymentService */
        $paymentService = app(PaymentService::class);
        $razorpayOrderId = (string) $order->payment->razorpay_order_id;
        $razorpayPaymentId = 'pay_TestVerified999';
        $validSignature = $paymentService->generateSignature($razorpayOrderId, $razorpayPaymentId);

        // Verify payment with valid HMAC-SHA256 signature
        $this->actingAs($customer)
            ->post(route('payment.verify', $order->order_number), [
                'razorpay_order_id' => $razorpayOrderId,
                'razorpay_payment_id' => $razorpayPaymentId,
                'razorpay_signature' => $validSignature,
            ])
            ->assertRedirect(route('checkout.confirmation', $order->order_number));

        $order->refresh();
        $variant->refresh();

        $this->assertSame(Order::PAYMENT_PAID, $order->payment_status);
        $this->assertSame(Order::STATUS_CONFIRMED, $order->order_status);
        $this->assertSame(Payment::STATUS_PAID, $order->payment->status);
        $this->assertSame(3, $variant->quantity);
        $this->assertSame(0, $variant->reserved_quantity);
    }

    public function test_invalid_razorpay_signature_is_rejected_and_releases_reserved_stock(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'status' => 'active']);
        $category = Category::factory()->create();
        $size10 = Size::factory()->create(['name' => '10']);

        $product = Product::factory()->create([
            'category_id' => $category->id,
            'price' => 2500,
            'sale_price' => null,
            'status' => 'active',
        ]);

        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'size_id' => $size10->id,
            'quantity' => 4,
            'reserved_quantity' => 0,
            'price' => 2500,
            'status' => 'active',
        ]);

        $this->actingAs($customer)->post(route('cart.add'), [
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity' => 1,
        ]);

        $this->actingAs($customer)->post(route('checkout.store'), [
            'shipping_name' => 'Amit Kumar',
            'shipping_phone' => '9899988877',
            'shipping_address' => 'Sector 18',
            'shipping_city' => 'Noida',
            'shipping_state' => 'Uttar Pradesh',
            'shipping_pincode' => '201301',
            'payment_method' => 'razorpay',
        ]);

        $order = Order::query()->with('payment')->where('user_id', $customer->id)->firstOrFail();

        // Submit forged signature
        $this->actingAs($customer)
            ->post(route('payment.verify', $order->order_number), [
                'razorpay_order_id' => (string) $order->payment->razorpay_order_id,
                'razorpay_payment_id' => 'pay_forged123',
                'razorpay_signature' => 'invalid_forged_signature_value',
            ])
            ->assertRedirect(route('payment.checkout', $order->order_number))
            ->assertSessionHas('error');

        $order->refresh();
        $variant->refresh();

        $this->assertSame(Order::PAYMENT_FAILED, $order->payment_status);
        $this->assertSame(4, $variant->quantity);
        $this->assertSame(0, $variant->reserved_quantity);
    }

    public function test_customer_cannot_access_another_customers_order_confirmation(): void
    {
        $owner = User::factory()->create(['role' => 'customer', 'status' => 'active']);
        $otherCustomer = User::factory()->create(['role' => 'customer', 'status' => 'active']);

        $order = Order::factory()->create([
            'user_id' => $owner->id,
            'order_number' => 'ORD-20261008-PRIV1',
        ]);

        $this->actingAs($otherCustomer)
            ->get(route('checkout.confirmation', $order->order_number))
            ->assertStatus(403);
    }
}
