<?php

namespace Tests\Feature;

use App\Http\Controllers\Auth\AuthController;
use App\Models\Category;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\Size;
use App\Models\User;
use App\Notifications\AdminNewOrderNotification;
use App\Notifications\OrderPlacedNotification;
use App\Notifications\OrderStatusUpdatedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PhaseSevenFinalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_placed_and_status_updated_notifications_are_sent_to_customer(): void
    {
        Notification::fake();

        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $customer = User::factory()->create(['role' => 'customer', 'status' => 'active']);
        $category = Category::factory()->create();
        $size9 = Size::factory()->create(['name' => '9']);

        $product = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Nike Pegasus Turbo',
            'price' => 3500,
            'sale_price' => 2999,
            'status' => 'active',
        ]);

        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'size_id' => $size9->id,
            'quantity' => 5,
            'reserved_quantity' => 0,
            'price' => 2999,
            'status' => 'active',
        ]);

        $this->actingAs($customer)->post(route('cart.add'), [
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity' => 1,
        ]);

        $this->actingAs($customer)->post(route('checkout.store'), [
            'shipping_name' => 'Vikram Singh',
            'shipping_phone' => '9812345678',
            'shipping_address' => '24 Linking Road',
            'shipping_city' => 'Mumbai',
            'shipping_state' => 'Maharashtra',
            'shipping_pincode' => '400050',
            'payment_method' => 'cod',
        ]);

        Notification::assertSentTo($customer, OrderPlacedNotification::class);
        Notification::assertSentTo($admin, AdminNewOrderNotification::class);

        $order = Order::query()->where('user_id', $customer->id)->firstOrFail();

        // Admin updates order status to shipped
        $this->actingAs($admin)
            ->patch(route('admin.orders.status', $order), [
                'order_status' => Order::STATUS_SHIPPED,
                'payment_status' => Order::PAYMENT_PAID,
            ])
            ->assertRedirect();

        Notification::assertSentTo($customer, OrderStatusUpdatedNotification::class);
    }

    public function test_admin_can_view_and_filter_payments_and_customer_is_forbidden(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $customer = User::factory()->create(['role' => 'customer', 'status' => 'active']);

        $order = Order::factory()->create([
            'user_id' => $customer->id,
            'order_number' => 'ORD-20261009-PAY01',
            'total_amount' => 4200,
            'payment_status' => Order::PAYMENT_PAID,
        ]);

        Payment::factory()->create([
            'order_id' => $order->id,
            'user_id' => $customer->id,
            'payment_method' => 'razorpay',
            'transaction_id' => 'pay_RzpTxn8888',
            'razorpay_order_id' => 'order_RzpOrd8888',
            'amount' => 4200,
            'status' => Payment::STATUS_PAID,
        ]);

        $this->actingAs($customer)
            ->get(route('admin.payments.index'))
            ->assertStatus(403);

        $this->actingAs($admin)
            ->get(route('admin.payments.index', ['method' => 'razorpay', 'status' => 'paid']))
            ->assertStatus(200)
            ->assertSee('pay_RzpTxn8888')
            ->assertSee('ORD-20261009-PAY01')
            ->assertSee('4,200');
    }

    public function test_seo_sitemap_and_product_json_ld_schema_are_generated(): void
    {
        $category = Category::factory()->create([
            'name' => 'Running Shoes',
            'slug' => 'running-shoes',
            'status' => 'active',
        ]);

        $size8 = Size::factory()->create(['name' => '8']);

        $product = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Asics Gel Kayano 30',
            'slug' => 'asics-gel-kayano-30',
            'sku' => 'ASICS-GK30',
            'brand' => 'Asics',
            'price' => 4999,
            'sale_price' => 3999,
            'status' => 'active',
        ]);

        ProductVariant::factory()->create([
            'product_id' => $product->id,
            'size_id' => $size8->id,
            'quantity' => 10,
            'status' => 'active',
        ]);

        // XML Sitemap check
        $sitemapResponse = $this->get(route('sitemap'));
        $sitemapResponse->assertStatus(200);
        $sitemapResponse->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $sitemapResponse->assertSee(route('products.category', 'running-shoes'));
        $sitemapResponse->assertSee(route('products.show', 'asics-gel-kayano-30'));

        // Product JSON-LD structured data check
        $productResponse = $this->get(route('products.show', 'asics-gel-kayano-30'));
        $productResponse->assertStatus(200);
        $productResponse->assertSee('application/ld+json', false);
        $productResponse->assertSee('https://schema.org/InStock', false);
        $productResponse->assertSee('ASICS-GK30');
    }

    public function test_complete_end_to_end_customer_and_admin_ecommerce_journey(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $category = Category::factory()->create(['name' => 'Slippers', 'slug' => 'slippers', 'status' => 'active']);
        $size7 = Size::factory()->create(['name' => '7', 'status' => 'active']);

        $product = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Puma Comfort Slide',
            'slug' => 'puma-comfort-slide',
            'price' => 1499,
            'sale_price' => 999,
            'status' => 'active',
        ]);

        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'size_id' => $size7->id,
            'sku' => 'PCS-7',
            'quantity' => 10,
            'reserved_quantity' => 0,
            'price' => 999,
            'status' => 'active',
        ]);

        // 1. Customer submits registration form and verifies 4-digit email OTP
        $this->post(route('register.submit'), [
            'name' => 'Neha Verma',
            'email' => 'neha@example.com',
            'phone' => '9876543219',
            'password' => 'SecurePass123',
            'password_confirmation' => 'SecurePass123',
        ])->assertRedirect(route('register.otp'));

        $otpCode = session(AuthController::PENDING_REGISTRATION_SESSION_KEY)['otp_code'];

        $this->post(route('register.otp.verify'), [
            'otp' => $otpCode,
        ])->assertRedirect(route('home'));

        $this->assertAuthenticated();

        // 2. Customer adds 2 pairs of Size 7 to cart
        $this->post(route('cart.add'), [
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity' => 2,
        ])->assertRedirect(route('cart.index'));

        // 3. Customer checks out via COD
        $this->post(route('checkout.store'), [
            'shipping_name' => 'Neha Verma',
            'shipping_phone' => '9876543219',
            'shipping_address' => '15 Brigade Road',
            'shipping_city' => 'Bengaluru',
            'shipping_state' => 'Karnataka',
            'shipping_pincode' => '560025',
            'payment_method' => 'cod',
        ]);

        $order = Order::query()->where('shipping_name', 'Neha Verma')->firstOrFail();
        $this->assertSame(8, $variant->fresh()->quantity);

        // 4. Admin marks order as Delivered and Paid
        $this->actingAs($admin)->patch(route('admin.orders.status', $order), [
            'order_status' => Order::STATUS_DELIVERED,
            'payment_status' => Order::PAYMENT_PAID,
        ])->assertRedirect();

        // 5. Customer views order details and sees Delivered status
        $customer = User::query()->where('email', 'neha@example.com')->firstOrFail();
        $this->actingAs($customer)
            ->get(route('orders.show', $order->order_number))
            ->assertStatus(200)
            ->assertSee($order->order_number)
            ->assertSee('Delivered');
    }

    public function test_admin_can_configure_delivery_charges_and_receive_order_item_notifications(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $customer = User::factory()->create(['name' => 'Rohan Mehta', 'role' => 'customer', 'status' => 'active']);
        $category = Category::factory()->create(['status' => 'active']);
        $size8 = Size::factory()->create(['name' => '8', 'status' => 'active']);

        $product = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Adidas Ultraboost Light',
            'price' => 1500,
            'sale_price' => 1200,
            'status' => 'active',
        ]);

        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'size_id' => $size8->id,
            'quantity' => 5,
            'reserved_quantity' => 0,
            'price' => 1200,
            'status' => 'active',
        ]);

        // Admin updates delivery charge to ₹120, free threshold to ₹5000, COD charge to ₹40, and admin_order_email
        $this->actingAs($admin)
            ->put(route('admin.settings.delivery.update'), [
                'delivery_charge' => 120,
                'free_shipping_threshold' => 5000,
                'cod_enabled' => 1,
                'cod_charge' => 40,
                'admin_order_email' => 'orders-alert@shoestore.com',
            ])
            ->assertRedirect(route('admin.settings.delivery'));

        $this->assertSame('orders-alert@shoestore.com', Setting::deliveryConfig()['admin_order_email']);

        // Customer adds item and places COD order
        $this->actingAs($customer)->post(route('cart.add'), [
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity' => 1,
        ]);

        $this->actingAs($customer)->post(route('checkout.store'), [
            'shipping_name' => 'Rohan Mehta',
            'shipping_phone' => '9811122233',
            'shipping_address' => '10 Connaught Place',
            'shipping_city' => 'New Delhi',
            'shipping_state' => 'Delhi',
            'shipping_pincode' => '110001',
            'payment_method' => 'cod',
        ]);

        $order = Order::query()->where('user_id', $customer->id)->firstOrFail();

        // Subtotal = 1200, Delivery = 120 + 40 COD fee = 160, Total = 1360
        $this->assertEquals(160.00, (float) $order->shipping_amount);
        $this->assertEquals(1360.00, (float) $order->total_amount);

        // Verify Admin email representation contains full customer & itemized order details and renders HTML view
        $mailMessage = (new AdminNewOrderNotification($order))->toMail($admin);
        $this->assertSame('emails.admin-new-order', $mailMessage->view);
        $this->assertStringContainsString($order->order_number, $mailMessage->subject);
        $this->assertStringContainsString('Rohan Mehta', $mailMessage->subject);

        $renderedAdminHtml = view('emails.admin-new-order', ['order' => $order->load(['user', 'items', 'payment'])])->render();
        $this->assertStringContainsString('Adidas Ultraboost Light', $renderedAdminHtml);
        $this->assertStringContainsString('10 Connaught Place', $renderedAdminHtml);
        $this->assertStringContainsString('1,360.00', $renderedAdminHtml);

        $renderedCustomerHtml = view('emails.order-placed', ['order' => $order])->render();
        $this->assertStringContainsString('Thank You for Your Order, Rohan Mehta!', $renderedCustomerHtml);
        $this->assertStringContainsString('Adidas Ultraboost Light', $renderedCustomerHtml);

        $renderedOtpHtml = view('emails.otp-verification', ['recipientName' => 'Rohan Mehta', 'otpCode' => '4829'])->render();
        $this->assertStringContainsString('4829', $renderedOtpHtml);

        // Verify Admin received database notification showing customer & ordered item
        $this->assertSame(1, $admin->unreadNotifications()->count());
        $notification = $admin->unreadNotifications()->first();
        $this->assertSame('Rohan Mehta', $notification->data['customer_name']);
        $this->assertStringContainsString('Adidas Ultraboost Light (Size 8 × 1)', $notification->data['items_summary']);

        // Admin views notifications page & marks notification as read
        $this->actingAs($admin)
            ->get(route('admin.notifications.index'))
            ->assertStatus(200)
            ->assertSee('Rohan Mehta')
            ->assertSee('Adidas Ultraboost Light (Size 8 × 1)');

        $this->actingAs($admin)
            ->post(route('admin.notifications.read', $notification->id))
            ->assertRedirect(route('admin.orders.show', $order->id));

        $this->assertSame(0, $admin->fresh()->unreadNotifications()->count());
    }

    public function test_customer_can_switch_pending_razorpay_order_to_cash_on_delivery(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $customer = User::factory()->create(['role' => 'customer', 'status' => 'active']);
        $category = Category::factory()->create(['status' => 'active']);
        $size10 = Size::factory()->create(['name' => '10', 'status' => 'active']);

        $product = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Reebok Nano X3',
            'price' => 2500,
            'sale_price' => 2500,
            'status' => 'active',
        ]);

        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'size_id' => $size10->id,
            'quantity' => 6,
            'reserved_quantity' => 0,
            'price' => 2500,
            'status' => 'active',
        ]);

        $this->actingAs($customer)->post(route('cart.add'), [
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity' => 2,
        ]);

        $this->actingAs($customer)->post(route('checkout.store'), [
            'shipping_name' => 'Karan Kapoor',
            'shipping_phone' => '9899887766',
            'shipping_address' => '88 Park Street',
            'shipping_city' => 'Kolkata',
            'shipping_state' => 'West Bengal',
            'shipping_pincode' => '700016',
            'payment_method' => 'razorpay',
        ]);

        $order = Order::query()->where('user_id', $customer->id)->firstOrFail();
        $this->assertSame(2, $variant->fresh()->reserved_quantity);
        $this->assertSame(6, $variant->fresh()->quantity);

        // Switch order from Razorpay to Cash on Delivery (COD)
        $this->actingAs($customer)
            ->post(route('payment.cod', $order->order_number))
            ->assertRedirect(route('checkout.confirmation', $order->order_number));

        $order->refresh();
        $variant->refresh();

        $this->assertSame('cod', $order->payment->payment_method);
        $this->assertSame(Order::STATUS_CONFIRMED, $order->order_status);
        $this->assertSame(4, $variant->quantity);
        $this->assertSame(0, $variant->reserved_quantity);
        $this->assertSame(1, $admin->unreadNotifications()->count());
    }
}
