<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\Wishlist;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * Display the customer storefront homepage with categories, featured, best sellers, new arrivals, and offers.
     */
    public function index(Request $request): View
    {
        $categories = Category::query()
            ->active()
            ->withCount(['products' => fn ($q) => $q->active()])
            ->orderBy('id')
            ->limit(8)
            ->get();

        $baseProductQuery = fn () => Product::query()
            ->active()
            ->with(['category', 'primaryImage', 'images', 'variants.size'])
            ->withSum('variants', 'quantity');

        $featuredProducts = $baseProductQuery()
            ->featured()
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        $bestSellers = $baseProductQuery()
            ->withSum('orderItems as total_units_sold', 'quantity')
            ->orderByDesc('total_units_sold')
            ->orderByDesc('featured')
            ->limit(4)
            ->get();

        $newArrivals = $baseProductQuery()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(4)
            ->get();

        $specialOffers = $baseProductQuery()
            ->whereNotNull('sale_price')
            ->whereColumn('sale_price', '<', 'price')
            ->orderByRaw('(price - sale_price) / price DESC')
            ->limit(4)
            ->get();

        $wishlistedIds = $this->resolveWishlistedProductIds($request);

        return view('frontend.home', [
            'categories' => $categories,
            'featuredProducts' => $featuredProducts,
            'bestSellers' => $bestSellers,
            'newArrivals' => $newArrivals,
            'specialOffers' => $specialOffers,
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
