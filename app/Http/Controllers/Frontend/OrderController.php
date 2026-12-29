<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use RuntimeException;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
    ) {}

    /**
     * Display the authenticated customer's order history with status filter tabs.
     */
    public function index(Request $request): View
    {
        $statusFilter = $request->string('status')->value();
        $allowedStatuses = [
            Order::STATUS_PENDING,
            Order::STATUS_CONFIRMED,
            Order::STATUS_PROCESSING,
            Order::STATUS_SHIPPED,
            Order::STATUS_DELIVERED,
            Order::STATUS_CANCELLED,
        ];

        $orders = Order::query()
            ->where('user_id', $request->user()->id)
            ->with(['items.product.primaryImage', 'payment'])
            ->when(in_array($statusFilter, $allowedStatuses, true), function ($query) use ($statusFilter): void {
                $query->where('order_status', $statusFilter);
            })
            ->latest('placed_at')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('orders.index', [
            'orders' => $orders,
            'statusFilter' => $statusFilter,
        ]);
    }

    /**
     * Display a specific customer order with status timeline, line items, and invoice summary.
     */
    public function show(Request $request, Order $order): View
    {
        Gate::authorize('view', $order);

        $order->load(['items.product.primaryImage', 'items.product.images', 'payment']);

        return view('orders.show', [
            'order' => $order,
        ]);
    }

    /**
     * Cancel a customer order if it is still pending or confirmed and restore stock.
     */
    public function cancel(Request $request, Order $order): RedirectResponse
    {
        Gate::authorize('cancel', $order);

        try {
            $this->orderService->cancelOrder($order);
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', "Order #{$order->order_number} has been cancelled and stock has been restored.");
    }
}
