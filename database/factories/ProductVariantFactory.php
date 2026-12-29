<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Size;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductVariant>
 */
class ProductVariantFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'size_id' => Size::factory(),
            'sku' => 'VAR-'.fake()->unique()->numerify('#####'),
            'quantity' => fake()->numberBetween(5, 20),
            'reserved_quantity' => 0,
            'price' => 2999.00,
            'status' => ProductVariant::STATUS_ACTIVE,
        ];
    }

    /**
     * Indicate that the variant is out of stock.
     */
    public function outOfStock(): static
    {
        return $this->state(fn (array $attributes): array => [
            'quantity' => 0,
        ]);
    }

    /**
     * Indicate that the variant is low on stock.
     */
    public function lowStock(): static
    {
        return $this->state(fn (array $attributes): array => [
            'quantity' => 2,
        ]);
    }
}
