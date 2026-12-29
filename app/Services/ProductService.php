<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Size;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductService
{
    /**
     * Create a new product along with its uploaded images and per-size inventory variants.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $uploadedImages
     */
    public function create(array $data, array $uploadedImages = [], ?int $createdBy = null): Product
    {
        return DB::transaction(function () use ($data, $uploadedImages, $createdBy): Product {
            $slug = $this->generateUniqueSlug((string) $data['name']);

            $product = Product::create([
                'category_id' => (int) $data['category_id'],
                'name' => (string) $data['name'],
                'slug' => $slug,
                'sku' => strtoupper(trim((string) $data['sku'])),
                'brand' => $data['brand'] ?? null,
                'description' => $data['description'] ?? null,
                'price' => (float) $data['price'],
                'sale_price' => isset($data['sale_price']) && $data['sale_price'] !== '' ? (float) $data['sale_price'] : null,
                'color' => $data['color'] ?? null,
                'featured' => (bool) ($data['featured'] ?? false),
                'status' => $data['status'] ?? Product::STATUS_ACTIVE,
                'created_by' => $createdBy,
            ]);

            if (! empty($uploadedImages)) {
                $this->storeUploadedImages($product, $uploadedImages);
            }

            if (! empty($data['variants']) && is_array($data['variants'])) {
                $this->syncVariants($product, $data['variants']);
            }

            return $product->load(['category', 'images', 'variants.size']);
        });
    }

    /**
     * Update an existing product, its uploaded images, and its per-size variants.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $uploadedImages
     */
    public function update(Product $product, array $data, array $uploadedImages = []): Product
    {
        return DB::transaction(function () use ($product, $data, $uploadedImages): Product {
            $slug = $product->name !== $data['name']
                ? $this->generateUniqueSlug((string) $data['name'], $product->id)
                : $product->slug;

            $product->update([
                'category_id' => (int) $data['category_id'],
                'name' => (string) $data['name'],
                'slug' => $slug,
                'sku' => strtoupper(trim((string) $data['sku'])),
                'brand' => $data['brand'] ?? null,
                'description' => $data['description'] ?? null,
                'price' => (float) $data['price'],
                'sale_price' => isset($data['sale_price']) && $data['sale_price'] !== '' ? (float) $data['sale_price'] : null,
                'color' => $data['color'] ?? null,
                'featured' => (bool) ($data['featured'] ?? false),
                'status' => $data['status'] ?? $product->status,
            ]);

            if (! empty($uploadedImages)) {
                $this->storeUploadedImages($product, $uploadedImages, promoteFirstToPrimary: true);
            }

            if (isset($data['variants']) && is_array($data['variants'])) {
                $this->syncVariants($product, $data['variants']);
            }

            return $product->load(['category', 'images', 'variants.size']);
        });
    }

    /**
     * Store uploaded product images on the public disk.
     *
     * @param  array<int, UploadedFile>  $uploadedImages
     */
    public function storeUploadedImages(Product $product, array $uploadedImages, bool $promoteFirstToPrimary = false): void
    {
        if ($promoteFirstToPrimary && ! empty($uploadedImages)) {
            $product->images()->update(['is_primary' => false]);
            $hasPrimary = false;
        } else {
            $hasPrimary = $product->images()->where('is_primary', true)->exists();
        }

        $maxSort = (int) $product->images()->max('sort_order');

        foreach (array_values($uploadedImages) as $index => $file) {
            $path = $file->store('products', 'public');

            ProductImage::create([
                'product_id' => $product->id,
                'image' => $path,
                'is_primary' => ! $hasPrimary && $index === 0,
                'sort_order' => $maxSort + $index + 1,
            ]);
        }
    }

    /**
     * Mark a specific image as the primary image for the product.
     */
    public function setPrimaryImage(Product $product, ProductImage $image): void
    {
        DB::transaction(function () use ($product, $image): void {
            $product->images()->update(['is_primary' => false]);
            $image->update(['is_primary' => true]);
        });
    }

    /**
     * Delete a product image from storage and database, reassigning primary if needed.
     */
    public function deleteImage(Product $product, ProductImage $image): void
    {
        DB::transaction(function () use ($product, $image): void {
            $wasPrimary = $image->is_primary;

            if (! str_starts_with($image->image, 'http://') && ! str_starts_with($image->image, 'https://')) {
                Storage::disk('public')->delete($image->image);
            }

            $image->delete();

            if ($wasPrimary) {
                $nextImage = $product->images()->orderBy('sort_order')->first();
                $nextImage?->update(['is_primary' => true]);
            }
        });
    }

    /**
     * Synchronize per-size product variants.
     *
     * @param  array<int|string, array<string, mixed>>  $variantsInput
     */
    public function syncVariants(Product $product, array $variantsInput): void
    {
        $defaultPrice = $product->effectivePrice();

        foreach ($variantsInput as $row) {
            $sizeId = (int) ($row['size_id'] ?? 0);
            if ($sizeId <= 0) {
                continue;
            }

            $enabled = isset($row['enabled']) ? (bool) $row['enabled'] : true;
            if (! $enabled) {
                continue;
            }

            $size = Size::find($sizeId);
            if (! $size) {
                continue;
            }

            $quantity = max(0, (int) ($row['quantity'] ?? 0));
            $price = isset($row['price']) && $row['price'] !== ''
                ? max(0, (float) $row['price'])
                : $defaultPrice;

            $rawSku = trim((string) ($row['sku'] ?? ''));
            $sku = $rawSku !== ''
                ? strtoupper($rawSku)
                : strtoupper($product->sku.'-S'.$size->name);

            // Ensure SKU uniqueness across other variants
            $conflictingSku = ProductVariant::query()
                ->where('sku', $sku)
                ->where(function ($query) use ($product, $sizeId): void {
                    $query->where('product_id', '!=', $product->id)
                        ->orWhere('size_id', '!=', $sizeId);
                })
                ->exists();

            if ($conflictingSku) {
                $sku = $sku.'-'.$product->id.'-'.$sizeId;
            }

            ProductVariant::updateOrCreate(
                [
                    'product_id' => $product->id,
                    'size_id' => $sizeId,
                ],
                [
                    'sku' => $sku,
                    'quantity' => $quantity,
                    'price' => $price,
                    'status' => $row['status'] ?? ProductVariant::STATUS_ACTIVE,
                ]
            );
        }
    }

    /**
     * Toggle product active/inactive status.
     */
    public function toggleStatus(Product $product): Product
    {
        $product->status = $product->status === Product::STATUS_ACTIVE
            ? Product::STATUS_INACTIVE
            : Product::STATUS_ACTIVE;

        $product->save();

        return $product;
    }

    /**
     * Generate a unique URL slug for a product.
     */
    private function generateUniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $baseSlug = Str::slug($name);
        if ($baseSlug === '') {
            $baseSlug = 'shoe-product';
        }

        $slug = $baseSlug;
        $counter = 1;

        while (
            Product::withTrashed()
                ->where('slug', $slug)
                ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $baseSlug.'-'.$counter;
            $counter++;
        }

        return $slug;
    }
}
