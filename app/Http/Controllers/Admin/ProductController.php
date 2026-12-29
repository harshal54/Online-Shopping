<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProductRequest;
use App\Http\Requests\Admin\UpdateProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Size;
use App\Services\ProductService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(
        private readonly ProductService $productService
    ) {}

    /**
     * Display the admin product listing with search, category, stock, and status filters.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Product::class);

        $search = trim($request->string('search')->value());
        $categoryId = $request->integer('category_id');
        $status = $request->string('status')->value();
        $stockFilter = $request->string('stock')->value();
        $threshold = (int) config('services.shoestore.low_stock_threshold', 3);

        $products = Product::query()
            ->with(['category', 'primaryImage', 'images'])
            ->withSum('variants', 'quantity')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%")
                        ->orWhere('brand', 'like', "%{$search}%");
                });
            })
            ->when($categoryId > 0, function ($query) use ($categoryId): void {
                $query->where('category_id', $categoryId);
            })
            ->when(in_array($status, [Product::STATUS_ACTIVE, Product::STATUS_INACTIVE], true), function ($query) use ($status): void {
                $query->where('status', $status);
            })
            ->when($stockFilter === 'out_of_stock', function ($query): void {
                $query->whereRaw('COALESCE((SELECT SUM(quantity) FROM product_variants WHERE product_variants.product_id = products.id), 0) = 0');
            })
            ->when($stockFilter === 'low_stock', function ($query) use ($threshold): void {
                $query->whereRaw(
                    'COALESCE((SELECT SUM(quantity) FROM product_variants WHERE product_variants.product_id = products.id), 0) BETWEEN 1 AND ?',
                    [$threshold]
                );
            })
            ->when($stockFilter === 'in_stock', function ($query) use ($threshold): void {
                $query->whereRaw(
                    'COALESCE((SELECT SUM(quantity) FROM product_variants WHERE product_variants.product_id = products.id), 0) > ?',
                    [$threshold]
                );
            })
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $categories = Category::query()->orderBy('name')->get();

        return view('admin.products.index', [
            'products' => $products,
            'categories' => $categories,
        ]);
    }

    /**
     * Show the form for creating a new product.
     */
    public function create(): View
    {
        Gate::authorize('create', Product::class);

        $categories = Category::query()->orderBy('name')->get();
        $sizes = Size::query()->active()->orderByRaw('CAST(name AS UNSIGNED), name')->get();

        return view('admin.products.create', [
            'categories' => $categories,
            'sizes' => $sizes,
        ]);
    }

    /**
     * Store a newly created product in storage.
     */
    public function store(StoreProductRequest $request): RedirectResponse
    {
        Gate::authorize('create', Product::class);

        $uploadedImages = $request->file('images', []);

        $product = $this->productService->create(
            data: $request->validated(),
            uploadedImages: is_array($uploadedImages) ? $uploadedImages : [],
            createdBy: $request->user()?->id,
        );

        return redirect()->route('admin.products.edit', $product)
            ->with('success', 'Product created successfully.');
    }

    /**
     * Display the specified product details in admin.
     */
    public function show(Product $product): View
    {
        Gate::authorize('view', $product);

        $product->load(['category', 'images', 'variants.size', 'creator']);

        return view('admin.products.show', [
            'product' => $product,
        ]);
    }

    /**
     * Show the form for editing the specified product.
     */
    public function edit(Product $product): View
    {
        Gate::authorize('update', $product);

        $product->load(['category', 'images', 'variants.size']);
        $categories = Category::query()->orderBy('name')->get();
        $sizes = Size::query()->active()->orderByRaw('CAST(name AS UNSIGNED), name')->get();
        $variantsBySize = $product->variants->keyBy('size_id');

        return view('admin.products.edit', [
            'product' => $product,
            'categories' => $categories,
            'sizes' => $sizes,
            'variantsBySize' => $variantsBySize,
        ]);
    }

    /**
     * Update the specified product in storage.
     */
    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        Gate::authorize('update', $product);

        $uploadedImages = $request->file('images', []);

        $this->productService->update(
            product: $product,
            data: $request->validated(),
            uploadedImages: is_array($uploadedImages) ? $uploadedImages : [],
        );

        return redirect()->route('admin.products.edit', $product)
            ->with('success', 'Product updated successfully.');
    }

    /**
     * Toggle product active/inactive status.
     */
    public function toggleStatus(Product $product): RedirectResponse
    {
        Gate::authorize('update', $product);

        $updated = $this->productService->toggleStatus($product);

        return back()->with('success', "Product '{$updated->name}' is now ".ucfirst($updated->status).'.');
    }

    /**
     * Mark an image as primary for the product.
     */
    public function setPrimaryImage(Product $product, ProductImage $image): RedirectResponse
    {
        Gate::authorize('update', $product);

        if ((int) $image->product_id !== (int) $product->id) {
            abort(404);
        }

        $this->productService->setPrimaryImage($product, $image);

        return back()->with('success', 'Primary product image updated.');
    }

    /**
     * Delete a product image.
     */
    public function destroyImage(Product $product, ProductImage $image): RedirectResponse
    {
        Gate::authorize('update', $product);

        if ((int) $image->product_id !== (int) $product->id) {
            abort(404);
        }

        $this->productService->deleteImage($product, $image);

        return back()->with('success', 'Product image deleted.');
    }

    /**
     * Soft-delete the specified product.
     */
    public function destroy(Product $product): RedirectResponse
    {
        Gate::authorize('delete', $product);

        $product->delete();

        return redirect()->route('admin.products.index')
            ->with('success', 'Product deleted successfully.');
    }
}
