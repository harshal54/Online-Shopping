<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'category_id',
    'name',
    'slug',
    'sku',
    'brand',
    'description',
    'price',
    'sale_price',
    'color',
    'featured',
    'status',
    'created_by',
])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, SoftDeletes;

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
            'price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'featured' => 'boolean',
        ];
    }

    /**
     * Get the category that owns the product.
     *
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Get the administrator who created the product.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the images for the product ordered by primary first and sort order.
     *
     * @return HasMany<ProductImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)
            ->orderByDesc('is_primary')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * Get the primary image for the product.
     *
     * @return HasOne<ProductImage, $this>
     */
    public function primaryImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)->orderByDesc('is_primary')->orderBy('sort_order');
    }

    /**
     * Get the size variants for the product.
     *
     * @return HasMany<ProductVariant, $this>
     */
    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    /**
     * Get the order items associated with the product.
     *
     * @return HasMany<OrderItem, $this>
     */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Get the wishlist entries for the product.
     *
     * @return HasMany<Wishlist, $this>
     */
    public function wishlists(): HasMany
    {
        return $this->hasMany(Wishlist::class);
    }

    /**
     * Scope a query to only include active products.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    /**
     * Scope a query to only include featured products.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('featured', true);
    }

    /**
     * Determine whether the product has a valid sale discount.
     */
    public function hasDiscount(): bool
    {
        return $this->sale_price !== null
            && (float) $this->sale_price > 0
            && (float) $this->sale_price < (float) $this->price;
    }

    /**
     * Get the effective selling price of the product.
     */
    public function effectivePrice(): float
    {
        if ($this->hasDiscount()) {
            return (float) $this->sale_price;
        }

        return (float) $this->price;
    }

    /**
     * Calculate the discount percentage (e.g., 25 for 25% OFF).
     */
    public function discountPercentage(): int
    {
        if (! $this->hasDiscount() || (float) $this->price <= 0) {
            return 0;
        }

        $regular = (float) $this->price;
        $sale = (float) $this->sale_price;

        return (int) round((($regular - $sale) / $regular) * 100);
    }

    /**
     * Get the total available stock across all variants.
     */
    public function totalStock(): int
    {
        if (array_key_exists('variants_sum_quantity', $this->attributes)) {
            return max(0, (int) $this->attributes['variants_sum_quantity']);
        }

        if ($this->relationLoaded('variants')) {
            return (int) $this->variants->sum(fn (ProductVariant $variant): int => $variant->availableQuantity());
        }

        return (int) $this->variants()->sum('quantity');
    }

    /**
     * Get the stock status key ('in_stock', 'low_stock', 'out_of_stock').
     */
    public function stockStatus(): string
    {
        $total = $this->totalStock();
        $threshold = (int) config('services.shoestore.low_stock_threshold', 3);

        if ($total <= 0) {
            return 'out_of_stock';
        }

        if ($total <= $threshold) {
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

    /**
     * Resolve the primary image URL for the product.
     */
    public function primaryImageUrl(): string
    {
        if ($this->relationLoaded('primaryImage') && $this->primaryImage) {
            return $this->primaryImage->imageUrl();
        }

        if ($this->relationLoaded('images') && $this->images->isNotEmpty()) {
            /** @var ProductImage $firstImage */
            $firstImage = $this->images->first();

            return $firstImage->imageUrl();
        }

        $image = $this->primaryImage()->first();

        if ($image) {
            return $image->imageUrl();
        }

        return 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=700&q=80';
    }
}
