<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Setting;
use Illuminate\Support\Collection;
use RuntimeException;

class CartService
{
    private const SESSION_KEY = 'cart';

    public function __construct(
        private readonly InventoryService $inventoryService
    ) {}

    /**
     * Add a product size variant to the cart after validating server-side stock.
     *
     * @return array<string, mixed>
     */
    public function add(int $productId, int $variantId, int $quantity = 1): array
    {
        if ($quantity <= 0) {
            throw new RuntimeException('Quantity must be at least 1.');
        }

        $product = Product::query()
            ->active()
            ->findOrFail($productId);

        /** @var ProductVariant $variant */
        $variant = ProductVariant::query()
            ->with('size')
            ->where('product_id', $product->id)
            ->where('status', ProductVariant::STATUS_ACTIVE)
            ->findOrFail($variantId);

        $cart = session()->get(self::SESSION_KEY, []);
        $key = (string) $variant->id;
        $existingQty = isset($cart[$key]) ? (int) $cart[$key]['quantity'] : 0;
        $newQuantity = $existingQty + $quantity;

        if (! $this->inventoryService->checkStock($variant, $newQuantity)) {
            $available = $variant->availableQuantity();
            if ($available <= 0) {
                throw new RuntimeException("Size {$variant->size?->name} is currently Out of Stock.");
            }

            throw new RuntimeException("Only {$available} unit(s) available for Size {$variant->size?->name}.");
        }

        $cart[$key] = [
            'variant_id' => $variant->id,
            'product_id' => $product->id,
            'quantity' => $newQuantity,
        ];

        session()->put(self::SESSION_KEY, $cart);

        return $this->calculateTotals();
    }

    /**
     * Update the quantity of a variant in the cart after checking available stock.
     *
     * @return array<string, mixed>
     */
    public function update(int $variantId, int $quantity): array
    {
        $cart = session()->get(self::SESSION_KEY, []);
        $key = (string) $variantId;

        if (! isset($cart[$key])) {
            throw new RuntimeException('Item not found in your cart.');
        }

        if ($quantity <= 0) {
            unset($cart[$key]);
            session()->put(self::SESSION_KEY, $cart);

            return $this->calculateTotals();
        }

        /** @var ProductVariant|null $variant */
        $variant = ProductVariant::query()
            ->with(['product', 'size'])
            ->find($variantId);

        if (! $variant || ! $variant->product || $variant->product->status !== Product::STATUS_ACTIVE) {
            unset($cart[$key]);
            session()->put(self::SESSION_KEY, $cart);

            throw new RuntimeException('This product is no longer available.');
        }

        if (! $this->inventoryService->checkStock($variant, $quantity)) {
            $available = $variant->availableQuantity();
            throw new RuntimeException("Only {$available} unit(s) available in stock for Size {$variant->size?->name}.");
        }

        $cart[$key]['quantity'] = $quantity;
        session()->put(self::SESSION_KEY, $cart);

        return $this->calculateTotals();
    }

    /**
     * Remove a variant item from the shopping cart.
     *
     * @return array<string, mixed>
     */
    public function remove(int $variantId): array
    {
        $cart = session()->get(self::SESSION_KEY, []);
        unset($cart[(string) $variantId]);
        session()->put(self::SESSION_KEY, $cart);

        return $this->calculateTotals();
    }

    /**
     * Empty the shopping cart completely.
     */
    public function clear(): void
    {
        session()->forget(self::SESSION_KEY);
    }

    /**
     * Return all cart line items hydrated from the database with live server-side prices.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function items(): Collection
    {
        $rawCart = session()->get(self::SESSION_KEY, []);
        if (empty($rawCart)) {
            return collect();
        }

        $variantIds = collect($rawCart)->pluck('variant_id')->map(fn ($id): int => (int) $id)->all();

        $variants = ProductVariant::query()
            ->with(['product.primaryImage', 'product.images', 'product.category', 'size'])
            ->whereIn('id', $variantIds)
            ->get()
            ->keyBy('id');

        $items = collect();
        $cleanedCart = [];

        foreach ($rawCart as $key => $row) {
            $variantId = (int) ($row['variant_id'] ?? $key);
            /** @var ProductVariant|null $variant */
            $variant = $variants->get($variantId);

            if (! $variant || ! $variant->product || $variant->product->status !== Product::STATUS_ACTIVE) {
                continue;
            }

            $product = $variant->product;
            $available = $variant->availableQuantity();
            $requestedQty = max(1, (int) ($row['quantity'] ?? 1));
            $effectiveQty = $available > 0 ? min($requestedQty, $available) : $requestedQty;

            // Server-side authoritative unit price
            $unitPrice = (float) $product->effectivePrice();
            $regularPrice = (float) $product->price;
            $lineSubtotal = round($unitPrice * $effectiveQty, 2);
            $lineDiscount = $regularPrice > $unitPrice
                ? round(($regularPrice - $unitPrice) * $effectiveQty, 2)
                : 0.0;

            $cleanedCart[(string) $variant->id] = [
                'variant_id' => $variant->id,
                'product_id' => $product->id,
                'quantity' => $effectiveQty,
            ];

            $items->push([
                'variant_id' => $variant->id,
                'product_id' => $product->id,
                'product' => $product,
                'variant' => $variant,
                'name' => $product->name,
                'slug' => $product->slug,
                'brand' => $product->brand,
                'color' => $product->color,
                'sku' => $variant->sku,
                'size' => $variant->size?->name ?? '—',
                'image_url' => $product->primaryImageUrl(),
                'regular_price' => $regularPrice,
                'price' => $unitPrice,
                'quantity' => $effectiveQty,
                'available_quantity' => $available,
                'in_stock' => $available >= $effectiveQty && $available > 0,
                'subtotal' => $lineSubtotal,
                'discount' => $lineDiscount,
            ]);
        }

        session()->put(self::SESSION_KEY, $cleanedCart);

        return $items;
    }

    /**
     * Calculate authoritative cart totals server-side.
     *
     * @return array{
     *     items: Collection<int, array<string, mixed>>,
     *     count: int,
     *     subtotal: float,
     *     discount: float,
     *     shipping: float,
     *     total: float
     * }
     */
    public function calculateTotals(): array
    {
        $items = $this->items();
        $subtotal = round((float) $items->sum('subtotal'), 2);
        $discount = round((float) $items->sum('discount'), 2);
        $count = (int) $items->sum('quantity');

        $deliveryConfig = Setting::deliveryConfig();
        $freeShippingThreshold = $deliveryConfig['free_shipping_threshold'];
        $defaultShippingFee = $deliveryConfig['delivery_charge'];

        $shipping = 0.0;
        if ($subtotal > 0) {
            if ($freeShippingThreshold <= 0 || $subtotal < $freeShippingThreshold) {
                $shipping = $defaultShippingFee;
            }
        }

        $total = round($subtotal + $shipping, 2);

        return [
            'items' => $items,
            'count' => $count,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'shipping' => $shipping,
            'total' => $total,
            'delivery_config' => $deliveryConfig,
        ];
    }

    /**
     * Alias for calculateTotals().
     *
     * @return array<string, mixed>
     */
    public function totals(): array
    {
        return $this->calculateTotals();
    }
}
