<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class CartController extends Controller
{
    public function __construct(
        private readonly CartService $cartService
    ) {}

    /**
     * Display the shopping cart page.
     */
    public function index(): View
    {
        $cart = $this->cartService->calculateTotals();

        return view('cart.index', [
            'cart' => $cart,
        ]);
    }

    /**
     * Add a product variant to the shopping cart.
     */
    public function add(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:20'],
        ]);

        try {
            $totals = $this->cartService->add(
                productId: (int) $validated['product_id'],
                variantId: (int) $validated['variant_id'],
                quantity: (int) $validated['quantity'],
            );
        } catch (RuntimeException $exception) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $exception->getMessage(),
                ], 422);
            }

            return back()->with('error', $exception->getMessage());
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Item added to your cart!',
                'cart_count' => $totals['count'],
                'totals' => $totals,
            ]);
        }

        return redirect()->route('cart.index')
            ->with('success', 'Product added to your shopping cart.');
    }

    /**
     * Update the quantity of a cart item.
     */
    public function update(Request $request, int $variantId): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:0', 'max:20'],
        ]);

        try {
            $totals = $this->cartService->update($variantId, (int) $validated['quantity']);
        } catch (RuntimeException $exception) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $exception->getMessage(),
                ], 422);
            }

            return back()->with('error', $exception->getMessage());
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Cart updated.',
                'cart_count' => $totals['count'],
                'totals' => $totals,
            ]);
        }

        return redirect()->route('cart.index')
            ->with('success', 'Shopping cart updated.');
    }

    /**
     * Remove a specific variant from the cart.
     */
    public function remove(Request $request, int $variantId): RedirectResponse|JsonResponse
    {
        $totals = $this->cartService->remove($variantId);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Item removed from cart.',
                'cart_count' => $totals['count'],
                'totals' => $totals,
            ]);
        }

        return redirect()->route('cart.index')
            ->with('success', 'Item removed from your cart.');
    }

    /**
     * Clear all items from the cart.
     */
    public function clear(): RedirectResponse
    {
        $this->cartService->clear();

        return redirect()->route('cart.index')
            ->with('success', 'Your shopping cart has been cleared.');
    }
}
