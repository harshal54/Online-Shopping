<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Size;
use App\Models\User;
use App\Models\Wishlist;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseTwoDatabaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_populates_complete_shoestore_dataset(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseHas('users', [
            'email' => 'admin@example.com',
            'role' => User::ROLE_ADMIN,
        ]);

        $this->assertDatabaseHas('users', [
            'email' => 'customer@example.com',
            'role' => User::ROLE_CUSTOMER,
        ]);

        $this->assertGreaterThanOrEqual(10, Category::count());
        $this->assertEquals(7, Size::count());
        $this->assertGreaterThanOrEqual(20, Product::count());
        $this->assertGreaterThanOrEqual(60, ProductImage::count());
        $this->assertGreaterThanOrEqual(80, ProductVariant::count());
        $this->assertGreaterThanOrEqual(5, Order::count());
        $this->assertGreaterThanOrEqual(5, Payment::count());
        $this->assertGreaterThanOrEqual(2, Wishlist::count());
    }

    public function test_product_discount_and_effective_price_calculation(): void
    {
        $product = Product::factory()->create([
            'price' => 3999.00,
            'sale_price' => 2999.00,
        ]);

        $this->assertTrue($product->hasDiscount());
        $this->assertSame(2999.0, $product->effectivePrice());
        $this->assertSame(25, $product->discountPercentage());
    }

    public function test_product_variant_per_size_stock_status_calculation(): void
    {
        $product = Product::factory()->create();
        $size6 = Size::factory()->create(['name' => '6']);
        $size7 = Size::factory()->create(['name' => '7']);
        $size8 = Size::factory()->create(['name' => '8']);

        $inStockVariant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'size_id' => $size6->id,
            'quantity' => 8,
            'reserved_quantity' => 0,
        ]);

        $lowStockVariant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'size_id' => $size7->id,
            'quantity' => 2,
            'reserved_quantity' => 0,
        ]);

        $outOfStockVariant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'size_id' => $size8->id,
            'quantity' => 0,
            'reserved_quantity' => 0,
        ]);

        $this->assertSame('in_stock', $inStockVariant->stockStatus());
        $this->assertSame('In Stock', $inStockVariant->stockStatusLabel());

        $this->assertSame('low_stock', $lowStockVariant->stockStatus());
        $this->assertSame('Low Stock', $lowStockVariant->stockStatusLabel());

        $this->assertSame('out_of_stock', $outOfStockVariant->stockStatus());
        $this->assertSame('Out of Stock', $outOfStockVariant->stockStatusLabel());
        $this->assertSame(10, $product->fresh()->totalStock());
    }

    public function test_historical_order_items_remain_intact_when_product_is_soft_deleted(): void
    {
        $customer = User::factory()->customer()->create();
        $product = Product::factory()->create([
            'name' => 'Nike Running Shoes',
            'sku' => 'NIK-9999',
            'price' => 3999.00,
            'sale_price' => 2999.00,
        ]);
        $size = Size::factory()->create(['name' => '9']);
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'size_id' => $size->id,
            'sku' => 'NIK-9999-S9',
            'price' => 2999.00,
        ]);

        $order = Order::factory()->create(['user_id' => $customer->id]);

        $orderItem = OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'product_name' => $product->name,
            'sku' => $variant->sku,
            'size' => $size->name,
            'quantity' => 2,
            'price' => 2999.00,
            'subtotal' => 5998.00,
        ]);

        $product->delete();

        $this->assertSoftDeleted('products', ['id' => $product->id]);

        $freshItem = $orderItem->fresh(['product', 'order']);
        $this->assertNotNull($freshItem);
        $this->assertSame('Nike Running Shoes', $freshItem->product_name);
        $this->assertSame('NIK-9999-S9', $freshItem->sku);
        $this->assertSame('9', $freshItem->size);
        $this->assertNotNull($freshItem->product);
    }
}
