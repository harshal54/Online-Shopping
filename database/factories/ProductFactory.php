<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $brands = ['Nike', 'Adidas', 'Puma', 'Skechers', 'Red Tape', 'Campus', 'Bata', 'Woodland'];
        $colors = ['Grey/Orange', 'Black/White', 'White/Blue', 'Navy/Red', 'Olive/Black', 'Brown'];
        $brand = fake()->randomElement($brands);
        $name = $brand.' '.ucwords(fake()->words(2, true)).' Shoes';
        $price = fake()->randomElement([1999, 2499, 2999, 3499, 3999, 4499, 4999]);
        $salePrice = $price - 500;

        return [
            'category_id' => Category::factory(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(1000, 99999),
            'sku' => strtoupper(Str::substr($brand, 0, 3)).'-'.fake()->unique()->numerify('####'),
            'brand' => $brand,
            'description' => 'Lightweight and comfortable footwear engineered with superior cushioning and durable grip for daily wear.',
            'price' => $price,
            'sale_price' => $salePrice,
            'color' => fake()->randomElement($colors),
            'featured' => fake()->boolean(35),
            'status' => Product::STATUS_ACTIVE,
            'created_by' => null,
        ];
    }

    /**
     * Indicate that the product is featured.
     */
    public function featured(): static
    {
        return $this->state(fn (array $attributes): array => [
            'featured' => true,
        ]);
    }

    /**
     * Indicate that the product is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => Product::STATUS_INACTIVE,
        ]);
    }
}
