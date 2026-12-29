<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateOrderStatusRequest;
use App\Models\Order;
use App\Models\Payment;
use App\Notifications\OrderStatusUpdatedNotification;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(
        private readonly InventoryService $inventoryService
    ) {}

    /**
     * Display the admin orders listing with status tabs, payment filter, and search.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Order::class);

        $search = trim($request->string('search')->value());
        $orderStatus = $request->string('status')->value();
        $paymentStatus = $request->string('payment_status')->value();

        $orders = Order::query()
            ->with(['user', 'payment'])
            ->withCount('items')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('order_number', 'like', "%{$search}%")
                        ->orWhere('shipping_name', 'like', "%{$search}%")
                        ->orWhere('shipping_phone', 'like', "%{$search}%")
                        ->orWhereHas('user', function ($userQuery) use ($search): void {
                            $userQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                        });
                });
            })
            ->when($orderStatus !== '', function ($query) use ($orderStatus): void {
                $query->where('order_status', $orderStatus);
            })
            ->when($paymentStatus !== '', function ($query) use ($paymentStatus): void {
                $query->where('payment_status', $paymentStatus);
            })
            ->orderByDesc('placed_at')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        return view('admin.orders.index', [
            'orders' => $orders,
            'currentStatus' => $orderStatus,
            'currentPaymentStatus' => $paymentStatus,
        ]);
    }

    /**
     * Display a single order's full details (items, customer, shipping address, payment).
     */
    public function show(Order $order): View
    {
        Gate::authorize('view', $order);

        $order->load(['user', 'items.product.primaryImage', 'payment', 'payments']);

        return view('admin.orders.show', [
            'order' => $order,
        ]);
    }

    /**
     * Update an order's status and payment status, restoring stock if a paid order is cancelled.
     */
    public function updateStatus(UpdateOrderStatusRequest $request, Order $order): RedirectResponse
    {
        Gate::authorize('update', $order);

        $validated = $request->validated();
        $newOrderStatus = $validated['order_status'];
        $newPaymentStatus = $validated['payment_status'] ?? $order->payment_status;

        DB::transaction(function () use ($order, $newOrderStatus, $newPaymentStatus): void {
            $wasNotCancelled = $order->order_status !== Order::STATUS_CANCELLED;
            $wasPaid = $order->payment_status === Order::PAYMENT_PAID;

            if ($wasNotCancelled && $wasPaid && $newOrderStatus === Order::STATUS_CANCELLED) {
                $this->inventoryService->restoreForOrder($order);
            }

            $order->update([
                'order_status' => $newOrderStatus,
                'payment_status' => $newPaymentStatus,
            ]);

            if ($order->payment) {
                $order->payment->update([
                    'status' => $newPaymentStatus,
                    'paid_at' => $newPaymentStatus === Payment::STATUS_PAID
                        ? ($order->payment->paid_at ?? now())
                        : $order->payment->paid_at,
                ]);
            }
        });

        $order->loadMissing('user');
        if ($order->user) {
            try {
                $order->user->notify(new OrderStatusUpdatedNotification($order->fresh()));
            } catch (\Throwable) {
                // Prevent mail transport issues from interrupting admin status updates
            }
        }

        return back()->with('success', "Order #{$order->order_number} status updated to ".ucfirst($newOrderStatus).'.');
    }
}
