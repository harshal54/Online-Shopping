<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Frontend\CheckoutRequest;
use App\Models\Order;
use App\Services\CartService;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use RuntimeException;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly CartService $cartService,
        private readonly OrderService $orderService,
    ) {}

    /**
     * Display the checkout page with saved addresses, shipping form, payment options, and order summary.
     */
    public function index(Request $request): View|RedirectResponse
    {
        $cart = $this->cartService->calculateTotals();

        if ($cart['items']->isEmpty()) {
            return redirect()->route('cart.index')
                ->with('error', 'Your shopping cart is empty. Add shoes or slippers before checking out.');
        }

        $user = $request->user();
        $addresses = $user->addresses()
            ->orderByDesc('is_default')
            ->orderByDesc('id')
            ->get();

        $defaultAddress = $addresses->firstWhere('is_default', true) ?? $addresses->first();

        return view('checkout.index', [
            'cart' => $cart,
            'addresses' => $addresses,
            'defaultAddress' => $defaultAddress,
            'user' => $user,
        ]);
    }

    /**
     * Place a new order from the current cart and direct to Razorpay payment or Order Confirmation.
     */
    public function store(CheckoutRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        try {
            $order = $this->orderService->createOrderFromCart(
                user: $request->user(),
                shippingData: $validated,
                paymentMethod: (string) $validated['payment_method'],
            );
        } catch (RuntimeException $exception) {
            return redirect()->route('cart.index')
                ->with('error', $exception->getMessage());
        }

        if ($validated['payment_method'] === 'cod') {
            return redirect()->route('checkout.confirmation', $order->order_number)
                ->with('success', "Order #{$order->order_number} placed successfully with Cash on Delivery!");
        }

        return redirect()->route('payment.checkout', $order->order_number);
    }

    /**
     * Display the order confirmation page.
     */
    public function confirmation(Request $request, Order $order): View
    {
        Gate::authorize('view', $order);

        $order->load(['items.product.primaryImage', 'items.product.images', 'payment']);

        return view('checkout.confirmation', [
            'order' => $order,
        ]);
    }
}
