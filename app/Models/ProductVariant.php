<?php

namespace App\Models;

use Database\Factories\ProductVariantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'product_id',
    'size_id',
    'sku',
    'quantity',
    'reserved_quantity',
    'price',
    'status',
])]
class ProductVariant extends Model
{
    /** @use HasFactory<ProductVariantFactory> */
    use HasFactory;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_INACTIVE = 'inactive';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'reserved_quantity' => 'integer',
            'price' => 'decimal:2',
        ];
    }

    /**
     * Get the product that owns the variant.
     *
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Get the size associated with the variant.
     *
     * @return BelongsTo<Size, $this>
     */
    public function size(): BelongsTo
    {
        return $this->belongsTo(Size::class);
    }

    /**
     * Calculate net purchasable stock (quantity minus reserved_quantity).
     */
    public function availableQuantity(): int
    {
        return max(0, (int) $this->quantity - (int) $this->reserved_quantity);
    }

    /**
     * Determine the variant stock status ('out_of_stock', 'low_stock', 'in_stock').
     */
    public function stockStatus(): string
    {
        $available = $this->availableQuantity();
        $threshold = (int) config('services.shoestore.low_stock_threshold', 3);

        if ($available <= 0) {
            return 'out_of_stock';
        }

        if ($available <= $threshold) {
            return 'low_stock';
        }

        return 'in_stock';
    }

    /**
     * Get the human-readable stock status label.
     */
    public function stockStatusLabel(): string
    {
        return match ($this->stockStatus()) {
            'out_of_stock' => 'Out of Stock',
            'low_stock' => 'Low Stock',
            default => 'In Stock',
        };
    }
}
