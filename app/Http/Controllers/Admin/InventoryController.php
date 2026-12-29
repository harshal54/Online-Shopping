<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateInventoryRequest;
use App\Models\ProductVariant;
use App\Models\Size;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function __construct(
        private readonly InventoryService $inventoryService
    ) {}

    /**
     * Display the per-size inventory management table.
     */
    public function index(Request $request): View
    {
        $search = trim($request->string('search')->value());
        $stockFilter = $request->string('stock')->value();
        $sizeId = $request->integer('size_id');
        $threshold = (int) config('services.shoestore.low_stock_threshold', 3);

        $variants = ProductVariant::query()
            ->with(['product.category', 'product.primaryImage', 'size'])
            ->whereHas('product')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('sku', 'like', "%{$search}%")
                        ->orWhereHas('product', function ($prodQuery) use ($search): void {
                            $prodQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('sku', 'like', "%{$search}%");
                        });
                });
            })
            ->when($sizeId > 0, function ($query) use ($sizeId): void {
                $query->where('size_id', $sizeId);
            })
            ->when($stockFilter === 'out_of_stock', function ($query): void {
                $query->whereRaw('GREATEST(0, CAST(quantity AS SIGNED) - CAST(reserved_quantity AS SIGNED)) = 0');
            })
            ->when($stockFilter === 'low_stock', function ($query) use ($threshold): void {
                $query->whereRaw(
                    'GREATEST(0, CAST(quantity AS SIGNED) - CAST(reserved_quantity AS SIGNED)) BETWEEN 1 AND ?',
                    [$threshold]
                );
            })
            ->when($stockFilter === 'in_stock', function ($query) use ($threshold): void {
                $query->whereRaw(
                    'GREATEST(0, CAST(quantity AS SIGNED) - CAST(reserved_quantity AS SIGNED)) > ?',
                    [$threshold]
                );
            })
            ->orderBy('quantity')
            ->orderBy('product_id')
            ->paginate(15)
            ->withQueryString();

        $sizes = Size::query()->orderByRaw('CAST(name AS UNSIGNED), name')->get();

        $summary = [
            'total_variants' => ProductVariant::whereHas('product')->count(),
            'low_stock_variants' => ProductVariant::whereHas('product')
                ->whereBetween('quantity', [1, $threshold])
                ->count(),
            'out_of_stock_variants' => ProductVariant::whereHas('product')
                ->where('quantity', 0)
                ->count(),
        ];

        return view('admin.inventory.index', [
            'variants' => $variants,
            'sizes' => $sizes,
            'summary' => $summary,
        ]);
    }

    /**
     * Update a variant's stock quantity and price.
     */
    public function update(UpdateInventoryRequest $request, ProductVariant $variant): RedirectResponse
    {
        $this->inventoryService->updateVariant($variant, $request->validated());

        return back()->with('success', "Inventory updated for SKU {$variant->sku}.");
    }
}
