<?php

namespace App\Services;

use App\Models\Order;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class InventoryService
{
    /**
     * Check if the given variant has at least the requested purchasable quantity.
     */
    public function checkStock(ProductVariant $variant, int $requestedQuantity): bool
    {
        if ($requestedQuantity <= 0) {
            return false;
        }

        if ($variant->status !== ProductVariant::STATUS_ACTIVE) {
            return false;
        }

        return $variant->availableQuantity() >= $requestedQuantity;
    }

    /**
     * Reserve stock for a variant using row-level locking inside a transaction.
     */
    public function reserve(int $variantId, int $quantity): ProductVariant
    {
        return DB::transaction(function () use ($variantId, $quantity): ProductVariant {
            /** @var ProductVariant $variant */
            $variant = ProductVariant::query()
                ->whereKey($variantId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($quantity <= 0 || $variant->availableQuantity() < $quantity) {
                throw new RuntimeException("Insufficient stock for size {$variant->size?->name}. Available: {$variant->availableQuantity()}.");
            }

            $variant->reserved_quantity += $quantity;
            $variant->save();

            return $variant;
        });
    }

    /**
     * Decrease actual stock for a variant safely with row locking (`lockForUpdate`).
     * Never allows `quantity < 0`.
     */
    public function decrease(int $variantId, int $quantity, bool $releaseReservation = false): ProductVariant
    {
        return DB::transaction(function () use ($variantId, $quantity, $releaseReservation): ProductVariant {
            /** @var ProductVariant $variant */
            $variant = ProductVariant::query()
                ->with('size')
                ->whereKey($variantId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($quantity <= 0) {
                throw new RuntimeException('Quantity to decrease must be greater than zero.');
            }

            $available = $releaseReservation ? (int) $variant->quantity : $variant->availableQuantity();

            if ($available < $quantity) {
                throw new RuntimeException("Out of stock or insufficient inventory for SKU {$variant->sku}. Available: {$available}.");
            }

            $variant->quantity = max(0, (int) $variant->quantity - $quantity);

            if ($releaseReservation && $variant->reserved_quantity > 0) {
                $variant->reserved_quantity = max(0, (int) $variant->reserved_quantity - $quantity);
            }

            $variant->save();

            return $variant;
        });
    }

    /**
     * Restore stock for an order when a paid/confirmed order is cancelled.
     */
    public function restoreForOrder(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            $order->loadMissing('items');

            foreach ($order->items as $item) {
                if (! $item->product_variant_id) {
                    continue;
                }

                $variant = ProductVariant::query()
                    ->whereKey($item->product_variant_id)
                    ->lockForUpdate()
                    ->first();

                if ($variant) {
                    $variant->quantity += (int) $item->quantity;
                    $variant->save();
                }
            }
        });
    }

    /**
     * Restore stock for a single variant directly.
     */
    public function restore(int $variantId, int $quantity): ProductVariant
    {
        return DB::transaction(function () use ($variantId, $quantity): ProductVariant {
            /** @var ProductVariant $variant */
            $variant = ProductVariant::query()
                ->whereKey($variantId)
                ->lockForUpdate()
                ->firstOrFail();

            $variant->quantity += max(0, $quantity);
            $variant->save();

            return $variant;
        });
    }

    /**
     * Update a variant's stock quantity, price, and status from Admin Inventory.
     *
     * @param  array{quantity: int, price?: float|numeric|null, status?: string|null}  $data
     */
    public function updateVariant(ProductVariant $variant, array $data): ProductVariant
    {
        return DB::transaction(function () use ($variant, $data): ProductVariant {
            /** @var ProductVariant $locked */
            $locked = ProductVariant::query()
                ->whereKey($variant->id)
                ->lockForUpdate()
                ->firstOrFail();

            $locked->quantity = max(0, (int) $data['quantity']);

            if (isset($data['price']) && $data['price'] !== '') {
                $locked->price = max(0, (float) $data['price']);
            }

            if (! empty($data['status'])) {
                $locked->status = (string) $data['status'];
            }

            $locked->save();

            return $locked;
        });
    }
}
