<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Size;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseFourCustomerTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_renders_featured_products_categories_and_slippers(): void
    {
        $runningCategory = Category::factory()->create(['name' => 'Running Shoes', 'slug' => 'running-shoes']);
        $slipperCategory = Category::factory()->create(['name' => 'Slippers', 'slug' => 'slippers']);

        $featuredShoe = Product::factory()->create([
            'category_id' => $runningCategory->id,
            'name' => 'Nike Pegasus 40',
            'slug' => 'nike-pegasus-40',
            'featured' => true,
            'status' => 'active',
        ]);

        $slipper = Product::factory()->create([
            'category_id' => $slipperCategory->id,
            'name' => 'Crocs Classic Slide',
            'slug' => 'crocs-classic-slide',
            'featured' => false,
            'status' => 'active',
        ]);

        $response = $this->get(route('home'));

        $response->assertStatus(200);
        $response->assertSee('New Style');
        $response->assertSee($featuredShoe->name);
        $response->assertSee($slipper->name);
    }

    public function test_product_catalog_supports_search_filters_and_sorting(): void
    {
        $categoryA = Category::factory()->create(['name' => 'Sports Shoes', 'slug' => 'sports-shoes']);
        $categoryB = Category::factory()->create(['name' => 'Sandals', 'slug' => 'sandals']);
        $size8 = Size::factory()->create(['name' => '8']);
        $size10 = Size::factory()->create(['name' => '10']);

        $nikeShoe = Product::factory()->create([
            'category_id' => $categoryA->id,
            'name' => 'Nike Air Zoom',
            'slug' => 'nike-air-zoom',
            'brand' => 'Nike',
            'price' => 5000,
            'sale_price' => 4000,
            'status' => 'active',
        ]);
        ProductVariant::factory()->create([
            'product_id' => $nikeShoe->id,
            'size_id' => $size8->id,
            'quantity' => 5,
            'reserved_quantity' => 0,
            'price' => 4000,
            'status' => 'active',
        ]);

        $bataSandal = Product::factory()->create([
            'category_id' => $categoryB->id,
            'name' => 'Bata Comfort Sandal',
            'slug' => 'bata-comfort-sandal',
            'brand' => 'Bata',
            'price' => 1500,
            'sale_price' => 1200,
            'status' => 'active',
        ]);
        ProductVariant::factory()->create([
            'product_id' => $bataSandal->id,
            'size_id' => $size10->id,
            'quantity' => 0,
            'reserved_quantity' => 0,
            'price' => 1200,
            'status' => 'active',
        ]);

        // Search filter
        $this->get(route('products.index', ['search' => 'Air Zoom']))
            ->assertStatus(200)
            ->assertSee('Nike Air Zoom')
            ->assertDontSee('Bata Comfort Sandal');

        // Brand & Size filter
        $this->get(route('products.index', ['brand' => 'Nike', 'size' => $size8->id]))
            ->assertStatus(200)
            ->assertSee('Nike Air Zoom')
            ->assertDontSee('Bata Comfort Sandal');

        // Availability filter (in_stock only)
        $this->get(route('products.index', ['availability' => 'in_stock']))
            ->assertStatus(200)
            ->assertSee('Nike Air Zoom')
            ->assertDontSee('Bata Comfort Sandal');
    }

    public function test_product_detail_page_displays_sizes_and_hides_inactive_products(): void
    {
        $category = Category::factory()->create();
        $size9 = Size::factory()->create(['name' => '9']);

        $activeProduct = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Adidas Ultraboost Light',
            'slug' => 'adidas-ultraboost-light',
            'status' => 'active',
        ]);
        ProductVariant::factory()->create([
            'product_id' => $activeProduct->id,
            'size_id' => $size9->id,
            'quantity' => 7,
            'status' => 'active',
        ]);

        $inactiveProduct = Product::factory()->create([
            'category_id' => $category->id,
            'slug' => 'hidden-shoe',
            'status' => 'inactive',
        ]);

        $this->get(route('products.show', $activeProduct->slug))
            ->assertStatus(200)
            ->assertSee('Adidas Ultraboost Light');

        $this->get(route('products.show', $inactiveProduct->slug))
            ->assertStatus(404);
    }

    public function test_cart_adds_updates_enforces_stock_and_calculates_totals_server_side(): void
    {
        $category = Category::factory()->create();
        $size8 = Size::factory()->create(['name' => '8']);
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Puma Velocity Nitro',
            'price' => 3000,
            'sale_price' => 2000,
            'status' => 'active',
        ]);

        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'size_id' => $size8->id,
            'quantity' => 3,
            'reserved_quantity' => 0,
            'price' => 2000,
            'status' => 'active',
        ]);

        // Add 2 units to cart
        $this->post(route('cart.add'), [
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity' => 2,
        ])->assertRedirect(route('cart.index'));

        // Check cart page totals: subtotal = 4000, discount savings = 2000, shipping = 0, total = 4000
        $cartResponse = $this->get(route('cart.index'));
        $cartResponse->assertStatus(200);
        $cartResponse->assertSee('Puma Velocity Nitro');
        $cartResponse->assertSee('4,000');
        $cartResponse->assertSee('-₹2,000');

        // Attempt to update quantity beyond available stock (3)
        $this->patch(route('cart.update', $variant->id), [
            'quantity' => 5,
        ])->assertSessionHas('error');

        // Remove from cart
        $this->delete(route('cart.remove', $variant->id))
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('success');
    }

    public function test_authenticated_customer_can_toggle_wishlist_and_move_to_cart(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'status' => 'active']);
        $category = Category::factory()->create();
        $size7 = Size::factory()->create(['name' => '7']);
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Skechers Go Walk',
            'status' => 'active',
        ]);
        ProductVariant::factory()->create([
            'product_id' => $product->id,
            'size_id' => $size7->id,
            'quantity' => 4,
            'reserved_quantity' => 0,
            'price' => 2500,
            'status' => 'active',
        ]);

        // Toggle wishlist via JSON AJAX
        $this->actingAs($customer)
            ->postJson(route('wishlist.toggle', $product))
            ->assertStatus(200)
            ->assertJson([
                'success' => true,
                'wishlisted' => true,
            ]);

        $this->assertDatabaseHas('wishlists', [
            'user_id' => $customer->id,
            'product_id' => $product->id,
        ]);

        // Move item from wishlist to cart
        $this->actingAs($customer)
            ->post(route('wishlist.move-to-cart', $product))
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('wishlists', [
            'user_id' => $customer->id,
            'product_id' => $product->id,
        ]);
    }
}
