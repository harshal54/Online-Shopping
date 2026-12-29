<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\Size;
use App\Models\Wishlist;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProductController extends Controller
{
    /**
     * Display the product catalog with search, category, brand, size, price range, availability, and sorting.
     */
    public function index(Request $request, ?Category $category = null): View
    {
        $search = trim($request->string('search')->value());
        $categorySlug = $category?->slug ?: $request->string('category')->value();
        $selectedBrands = array_values(array_filter((array) $request->input('brands', [])));
        if ($request->filled('brand') && is_string($request->input('brand'))) {
            $selectedBrands[] = $request->string('brand')->value();
        }
        $selectedSizes = array_values(array_filter((array) $request->input('sizes', [])));
        if ($request->filled('size') && ! is_array($request->input('size'))) {
            $selectedSizes[] = (string) $request->input('size');
        }
        $minPrice = $request->filled('min_price') ? max(0, (float) $request->input('min_price')) : null;
        $maxPrice = $request->filled('max_price') ? max(0, (float) $request->input('max_price')) : null;
        $inStockOnly = $request->boolean('in_stock') || $request->string('availability')->value() === 'in_stock';
        $offersOnly = $request->boolean('offers');
        $sort = $request->string('sort', 'popular')->value();

        $activeCategory = $category;
        if (! $activeCategory && $categorySlug !== '') {
            $activeCategory = Category::query()
                ->active()
                ->where('slug', $categorySlug)
                ->first();
        }

        $query = Product::query()
            ->active()
            ->with(['category', 'primaryImage', 'images', 'variants.size'])
            ->withSum('variants', 'quantity')
            ->when($activeCategory !== null, function ($q) use ($activeCategory): void {
                $q->where('category_id', $activeCategory->id);
            })
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($subQuery) use ($search): void {
                    $subQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('brand', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhereHas('category', function ($catQuery) use ($search): void {
                            $catQuery->where('name', 'like', "%{$search}%");
                        });
                });
            })
            ->when(! empty($selectedBrands), function ($q) use ($selectedBrands): void {
                $q->whereIn('brand', $selectedBrands);
            })
            ->when(! empty($selectedSizes), function ($q) use ($selectedSizes): void {
                $q->whereHas('variants', function ($varQuery) use ($selectedSizes): void {
                    $varQuery->whereColumn('quantity', '>', 'reserved_quantity')
                        ->whereHas('size', function ($sizeQuery) use ($selectedSizes): void {
                            $sizeQuery->whereIn('name', $selectedSizes)
                                ->orWhereIn('id', $selectedSizes);
                        });
                });
            })
            ->when($minPrice !== null, function ($q) use ($minPrice): void {
                $q->whereRaw('COALESCE(NULLIF(sale_price, 0), price) >= ?', [$minPrice]);
            })
            ->when($maxPrice !== null && $maxPrice > 0, function ($q) use ($maxPrice): void {
                $q->whereRaw('COALESCE(NULLIF(sale_price, 0), price) <= ?', [$maxPrice]);
            })
            ->when($inStockOnly, function ($q): void {
                $q->whereHas('variants', function ($varQuery): void {
                    $varQuery->whereColumn('quantity', '>', 'reserved_quantity');
                });
            })
            ->when($offersOnly, function ($q): void {
                $q->whereNotNull('sale_price')->whereColumn('sale_price', '<', 'price');
            });

        // Apply deterministic sorting
        match ($sort) {
            'price_asc' => $query->orderByRaw('COALESCE(NULLIF(sale_price, 0), price) ASC')->orderBy('id'),
            'price_desc' => $query->orderByRaw('COALESCE(NULLIF(sale_price, 0), price) DESC')->orderByDesc('id'),
            'newest' => $query->orderByDesc('created_at')->orderByDesc('id'),
            default => $query->orderByDesc('featured')->orderByDesc('id'),
        };

        $products = $query->paginate(9)->withQueryString();

        // Sidebar filter metadata
        $categories = Category::query()
            ->active()
            ->withCount(['products' => fn ($q) => $q->active()])
            ->orderBy('name')
            ->get();

        $sizes = Size::query()
            ->active()
            ->get()
            ->sortBy(fn (Size $size): int => (int) $size->name)
            ->values();

        $brands = Product::query()
            ->active()
            ->whereNotNull('brand')
            ->select('brand', DB::raw('COUNT(*) as products_count'))
            ->groupBy('brand')
            ->orderByDesc('products_count')
            ->get();

        $wishlistedIds = $this->resolveWishlistedProductIds($request);

        return view('products.index', [
            'products' => $products,
            'categories' => $categories,
            'activeCategory' => $activeCategory,
            'sizes' => $sizes,
            'brands' => $brands,
            'selectedBrands' => $selectedBrands,
            'selectedSizes' => $selectedSizes,
            'sort' => $sort,
            'wishlistedIds' => $wishlistedIds,
        ]);
    }

    /**
     * Display the product catalog pre-filtered by category slug.
     */
    public function category(Request $request, Category $category): View
    {
        return $this->index($request, $category);
    }

    /**
     * Display the product details page with image gallery, size selector, and stock status.
     */
    public function show(Request $request, Product $product): View
    {
        if ($product->status !== Product::STATUS_ACTIVE && ! ($request->user()?->isAdmin())) {
            abort(404);
        }

        $product->load([
            'category',
            'images',
            'variants' => fn ($q) => $q->with('size')->where('status', 'active'),
        ]);

        // Sort variants numerically by size name
        $sortedVariants = $product->variants
            ->sortBy(fn ($variant) => (int) ($variant->size?->name ?? 0))
            ->values();

        // Preselect requested size or first in-stock variant
        $requestedSize = $request->string('size')->value();
        $defaultVariant = $sortedVariants->first(
            fn ($v) => $requestedSize !== '' && $v->size?->name === $requestedSize
        ) ?? $sortedVariants->first(fn ($v) => $v->availableQuantity() > 0)
          ?? $sortedVariants->first();

        $relatedProducts = Product::query()
            ->active()
            ->with(['category', 'primaryImage', 'images', 'variants.size'])
            ->withSum('variants', 'quantity')
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->limit(4)
            ->get();

        $wishlistedIds = $this->resolveWishlistedProductIds($request);

        return view('products.show', [
            'product' => $product,
            'variants' => $sortedVariants,
            'defaultVariant' => $defaultVariant,
            'relatedProducts' => $relatedProducts,
            'wishlistedIds' => $wishlistedIds,
        ]);
    }

    /**
     * Resolve wishlisted product IDs for the current user or session.
     *
     * @return array<int, int>
     */
    private function resolveWishlistedProductIds(Request $request): array
    {
        if ($request->user()) {
            return Wishlist::query()
                ->where('user_id', $request->user()->id)
                ->pluck('product_id')
                ->map(fn ($id): int => (int) $id)
                ->all();
        }

        return array_map('intval', session()->get('guest_wishlist', []));
    }
}
