<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Size;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PhaseSixOrdersAndAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_view_own_orders_and_cannot_view_other_customers_orders(): void
    {
        $customerA = User::factory()->create(['role' => 'customer', 'status' => 'active']);
        $customerB = User::factory()->create(['role' => 'customer', 'status' => 'active']);

        $orderA = Order::factory()->create([
            'user_id' => $customerA->id,
            'order_number' => 'ORD-20261009-CUSTA',
            'order_status' => Order::STATUS_SHIPPED,
            'payment_status' => Order::PAYMENT_PAID,
            'total_amount' => 3499,
        ]);

        $orderB = Order::factory()->create([
            'user_id' => $customerB->id,
            'order_number' => 'ORD-20261009-CUSTB',
            'order_status' => Order::STATUS_DELIVERED,
            'payment_status' => Order::PAYMENT_PAID,
            'total_amount' => 1999,
        ]);

        // Customer A sees only their own order on /my-orders
        $this->actingAs($customerA)
            ->get(route('orders.index'))
            ->assertStatus(200)
            ->assertSee('ORD-20261009-CUSTA')
            ->assertDontSee('ORD-20261009-CUSTB');

        // Customer A can view their own order detail & timeline
        $this->actingAs($customerA)
            ->get(route('orders.show', $orderA->order_number))
            ->assertStatus(200)
            ->assertSee('ORD-20261009-CUSTA')
            ->assertSee('Out for Delivery');

        // Customer A is forbidden from viewing Customer B's order
        $this->actingAs($customerA)
            ->get(route('orders.show', $orderB->order_number))
            ->assertStatus(403);
    }

    public function test_customer_can_cancel_confirmed_order_and_stock_is_restored(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'status' => 'active']);
        $category = Category::factory()->create();
        $size9 = Size::factory()->create(['name' => '9']);

        $product = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Puma Running Pro',
            'status' => 'active',
        ]);

        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'size_id' => $size9->id,
            'quantity' => 3,
            'reserved_quantity' => 0,
            'price' => 2999,
            'status' => 'active',
        ]);

        $order = Order::factory()->create([
            'user_id' => $customer->id,
            'order_number' => 'ORD-20261009-CANC1',
            'order_status' => Order::STATUS_CONFIRMED,
            'payment_status' => Order::PAYMENT_PAID,
            'total_amount' => 5998,
        ]);

        OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'product_name' => $product->name,
            'size' => '9',
            'quantity' => 2,
            'price' => 2999,
            'subtotal' => 5998,
        ]);

        Payment::factory()->create([
            'order_id' => $order->id,
            'user_id' => $customer->id,
            'payment_method' => 'razorpay',
            'amount' => 5998,
            'status' => Payment::STATUS_PAID,
        ]);

        $this->actingAs($customer)
            ->patch(route('orders.cancel', $order->order_number))
            ->assertRedirect()
            ->assertSessionHas('success');

        $order->refresh();
        $variant->refresh();

        $this->assertSame(Order::STATUS_CANCELLED, $order->order_status);
        $this->assertSame(Order::PAYMENT_REFUNDED, $order->payment_status);
        $this->assertSame(5, $variant->quantity);
    }

    public function test_shipped_order_cannot_be_cancelled_by_customer(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'status' => 'active']);

        $order = Order::factory()->create([
            'user_id' => $customer->id,
            'order_number' => 'ORD-20261009-SHIP1',
            'order_status' => Order::STATUS_SHIPPED,
            'payment_status' => Order::PAYMENT_PAID,
        ]);

        $this->actingAs($customer)
            ->patch(route('orders.cancel', $order->order_number))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(Order::STATUS_SHIPPED, $order->fresh()->order_status);
    }

    public function test_customer_can_update_profile_password_and_manage_addresses(): void
    {
        $customer = User::factory()->create([
            'name' => 'Old Name',
            'email' => 'old@example.com',
            'password' => Hash::make('OldPassword123'),
            'role' => 'customer',
            'status' => 'active',
        ]);

        // Account overview page renders
        $this->actingAs($customer)
            ->get(route('account.index'))
            ->assertStatus(200)
            ->assertSee('Hello, Old Name!');

        // Update profile details
        $this->actingAs($customer)
            ->patch(route('account.profile.update'), [
                'name' => 'New Customer Name',
                'email' => 'new@example.com',
                'phone' => '9876500000',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $customer->refresh();
        $this->assertSame('New Customer Name', $customer->name);
        $this->assertSame('new@example.com', $customer->email);
        $this->assertSame('9876500000', $customer->phone);

        // Update password
        $this->actingAs($customer)
            ->put(route('account.password.update'), [
                'current_password' => 'OldPassword123',
                'password' => 'NewSecurePass456',
                'password_confirmation' => 'NewSecurePass456',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertTrue(Hash::check('NewSecurePass456', $customer->fresh()->password));

        // Add two delivery addresses and switch default
        $this->actingAs($customer)
            ->post(route('account.addresses.store'), [
                'full_name' => 'New Customer Name',
                'phone' => '9876500000',
                'address' => '101 First Ave',
                'city' => 'Pune',
                'state' => 'Maharashtra',
                'pincode' => '411001',
                'country' => 'India',
            ])
            ->assertRedirect();

        $firstAddress = Address::query()->where('user_id', $customer->id)->firstOrFail();
        $this->assertTrue($firstAddress->is_default);

        $this->actingAs($customer)
            ->post(route('account.addresses.store'), [
                'full_name' => 'New Customer Name',
                'phone' => '9876500000',
                'address' => '202 Second Blvd',
                'city' => 'Delhi',
                'state' => 'Delhi',
                'pincode' => '110001',
                'country' => 'India',
                'is_default' => '1',
            ])
            ->assertRedirect();

        $this->assertFalse($firstAddress->fresh()->is_default);

        // Set first address back as default
        $this->actingAs($customer)
            ->patch(route('account.addresses.default', $firstAddress))
            ->assertRedirect();

        $this->assertTrue($firstAddress->fresh()->is_default);
    }
}
