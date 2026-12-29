<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Size;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PhaseThreeAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create([
            'email' => 'admin@example.com',
        ]);
    }

    public function test_admin_can_create_update_and_delete_category(): void
    {
        $createResponse = $this->actingAs($this->admin)->post(route('admin.categories.store'), [
            'name' => 'Trail Running Shoes',
            'description' => 'All-terrain running shoes',
            'status' => 'active',
        ]);

        $createResponse->assertRedirect(route('admin.categories.index'));
        $this->assertDatabaseHas('categories', [
            'name' => 'Trail Running Shoes',
            'slug' => 'trail-running-shoes',
            'status' => 'active',
        ]);

        $category = Category::where('slug', 'trail-running-shoes')->firstOrFail();

        $updateResponse = $this->actingAs($this->admin)->put(route('admin.categories.update', $category), [
            'name' => 'Pro Trail Shoes',
            'description' => 'Updated description',
            'status' => 'inactive',
        ]);

        $updateResponse->assertRedirect(route('admin.categories.index'));
        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'Pro Trail Shoes',
            'status' => 'inactive',
        ]);

        $deleteResponse = $this->actingAs($this->admin)->delete(route('admin.categories.destroy', $category));
        $deleteResponse->assertRedirect(route('admin.categories.index'));
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_admin_can_create_product_with_images_and_per_size_variants(): void
    {
        Storage::fake('public');

        $category = Category::factory()->create(['name' => 'Running Shoes']);
        $size8 = Size::factory()->create(['name' => '8']);
        $size9 = Size::factory()->create(['name' => '9']);

        $response = $this->actingAs($this->admin)->post(route('admin.products.store'), [
            'name' => 'Nike Pegasus Turbo',
            'category_id' => $category->id,
            'brand' => 'Nike',
            'sku' => 'NIK-5001',
            'description' => 'Responsive running shoe.',
            'price' => 3999,
            'sale_price' => 2999,
            'color' => 'Grey/Orange',
            'featured' => 1,
            'status' => 'active',
            'images' => [
                UploadedFile::fake()->image('shoe-front.jpg', 600, 600),
                UploadedFile::fake()->image('shoe-side.jpg', 600, 600),
            ],
            'variants' => [
                [
                    'size_id' => $size8->id,
                    'sku' => 'NIK-5001-S8',
                    'quantity' => 6,
                    'price' => 2999,
                ],
                [
                    'size_id' => $size9->id,
                    'sku' => 'NIK-5001-S9',
                    'quantity' => 2,
                    'price' => 2999,
                ],
            ],
        ]);

        $product = Product::where('sku', 'NIK-5001')->firstOrFail();
        $response->assertRedirect(route('admin.products.edit', $product));

        $this->assertCount(2, $product->images);
        $this->assertTrue($product->images->where('is_primary', true)->isNotEmpty());
        $this->assertCount(2, $product->variants);
        $this->assertSame(8, $product->totalStock());
    }

    public function test_admin_can_toggle_product_status_and_soft_delete_product(): void
    {
        $product = Product::factory()->create(['status' => 'active']);

        $this->actingAs($this->admin)
            ->patch(route('admin.products.toggle-status', $product))
            ->assertRedirect();

        $this->assertSame('inactive', $product->fresh()->status);

        $this->actingAs($this->admin)
            ->delete(route('admin.products.destroy', $product))
            ->assertRedirect(route('admin.products.index'));

        $this->assertSoftDeleted('products', ['id' => $product->id]);
    }

    public function test_admin_can_update_inventory_and_cancelling_paid_order_restores_stock(): void
    {
        $product = Product::factory()->create();
        $size = Size::factory()->create(['name' => '9']);
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'size_id' => $size->id,
            'quantity' => 5,
            'price' => 2999,
        ]);

        $this->actingAs($this->admin)
            ->patch(route('admin.inventory.update', $variant), [
                'quantity' => 12,
                'price' => 2799,
            ])
            ->assertRedirect();

        $this->assertSame(12, $variant->fresh()->quantity);

        $customer = User::factory()->customer()->create();
        $order = Order::factory()->create([
            'user_id' => $customer->id,
            'payment_status' => Order::PAYMENT_PAID,
            'order_status' => Order::STATUS_PROCESSING,
        ]);

        OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'quantity' => 3,
        ]);

        // Cancel the paid order via Admin OrderController -> should restore 3 units (12 + 3 = 15)
        $this->actingAs($this->admin)
            ->patch(route('admin.orders.status', $order), [
                'order_status' => Order::STATUS_CANCELLED,
                'payment_status' => Order::PAYMENT_REFUNDED,
            ])
            ->assertRedirect();

        $this->assertSame(Order::STATUS_CANCELLED, $order->fresh()->order_status);
        $this->assertSame(15, $variant->fresh()->quantity);
    }

    public function test_admin_can_manage_customers_and_view_reports(): void
    {
        $customer = User::factory()->customer()->create(['status' => 'active']);

        $this->actingAs($this->admin)
            ->patch(route('admin.customers.toggle-status', $customer))
            ->assertRedirect();

        $this->assertSame('inactive', $customer->fresh()->status);

        $this->actingAs($this->admin)
            ->delete(route('admin.customers.destroy', $customer))
            ->assertRedirect(route('admin.customers.index'));

        $this->assertSoftDeleted('users', ['id' => $customer->id]);

        $reportResponse = $this->actingAs($this->admin)->get(route('admin.reports.index', ['period' => 'this_month']));
        $reportResponse->assertStatus(200);
        $reportResponse->assertSee('Total Revenue (Paid)');
    }
}
