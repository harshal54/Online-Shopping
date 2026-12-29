<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Wishlist;
use App\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class WishlistController extends Controller
{
    public function __construct(
        private readonly CartService $cartService
    ) {}

    /**
     * Display the customer's wishlist.
     */
    public function index(Request $request): View
    {
        if ($request->user()) {
            $productIds = Wishlist::query()
                ->where('user_id', $request->user()->id)
                ->pluck('product_id')
                ->all();
        } else {
            $productIds = array_map('intval', session()->get('guest_wishlist', []));
        }

        $products = Product::query()
            ->active()
            ->with(['category', 'primaryImage', 'images', 'variants.size'])
            ->withSum('variants', 'quantity')
            ->whereIn('id', $productIds)
            ->get();

        return view('frontend.wishlist', [
            'products' => $products,
            'wishlistedIds' => array_map('intval', $productIds),
        ]);
    }

    /**
     * Toggle a product in the customer's wishlist (supports AJAX JSON and standard form redirects).
     */
    public function toggle(Request $request, Product $product): RedirectResponse|JsonResponse
    {
        $added = false;

        if ($request->user()) {
            $existing = Wishlist::query()
                ->where('user_id', $request->user()->id)
                ->where('product_id', $product->id)
                ->first();

            if ($existing) {
                $existing->delete();
                $added = false;
            } else {
                Wishlist::create([
                    'user_id' => $request->user()->id,
                    'product_id' => $product->id,
                ]);
                $added = true;
            }
        } else {
            $guestWishlist = array_map('intval', session()->get('guest_wishlist', []));
            if (in_array($product->id, $guestWishlist, true)) {
                $guestWishlist = array_values(array_diff($guestWishlist, [$product->id]));
                $added = false;
            } else {
                $guestWishlist[] = $product->id;
                $added = true;
            }
            session()->put('guest_wishlist', $guestWishlist);
        }

        $message = $added
            ? "{$product->name} added to your wishlist."
            : "{$product->name} removed from your wishlist.";

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'wishlisted' => $added,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * Move a wishlisted product into the shopping cart and remove it from the wishlist.
     */
    public function moveToCart(Request $request, Product $product): RedirectResponse
    {
        $variantId = $request->integer('variant_id');

        if ($variantId <= 0) {
            /** @var ProductVariant|null $firstAvailable */
            $firstAvailable = $product->variants()
                ->where('status', ProductVariant::STATUS_ACTIVE)
                ->whereColumn('quantity', '>', 'reserved_quantity')
                ->orderBy('id')
                ->first();

            if (! $firstAvailable) {
                return back()->with('error', 'This product is currently out of stock in all sizes.');
            }

            $variantId = $firstAvailable->id;
        }

        try {
            $this->cartService->add($product->id, $variantId, 1);
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        if ($request->user()) {
            Wishlist::query()
                ->where('user_id', $request->user()->id)
                ->where('product_id', $product->id)
                ->delete();
        } else {
            $guestWishlist = array_map('intval', session()->get('guest_wishlist', []));
            session()->put('guest_wishlist', array_values(array_diff($guestWishlist, [$product->id])));
        }

        return redirect()->route('cart.index')
            ->with('success', "{$product->name} moved to your cart.");
    }

    /**
     * Remove a product from the wishlist.
     */
    public function destroy(Request $request, Product $product): RedirectResponse
    {
        if ($request->user()) {
            Wishlist::query()
                ->where('user_id', $request->user()->id)
                ->where('product_id', $product->id)
                ->delete();
        } else {
            $guestWishlist = array_map('intval', session()->get('guest_wishlist', []));
            session()->put('guest_wishlist', array_values(array_diff($guestWishlist, [$product->id])));
        }

        return back()->with('success', "{$product->name} removed from your wishlist.");
    }
}
