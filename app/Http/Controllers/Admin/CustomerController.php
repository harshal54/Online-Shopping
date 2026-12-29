<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    /**
     * Display the admin customers listing with order counts and total spend.
     */
    public function index(Request $request): View
    {
        $search = trim($request->string('search')->value());
        $status = $request->string('status')->value();

        $customers = User::query()
            ->where('role', User::ROLE_CUSTOMER)
            ->withCount('orders')
            ->withSum([
                'orders as total_spent' => function ($query): void {
                    $query->where('payment_status', Order::PAYMENT_PAID)
                        ->where('order_status', '!=', Order::STATUS_CANCELLED);
                },
            ], 'total_amount')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->when(in_array($status, [User::STATUS_ACTIVE, User::STATUS_INACTIVE], true), function ($query) use ($status): void {
                $query->where('status', $status);
            })
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        return view('admin.customers.index', [
            'customers' => $customers,
        ]);
    }

    /**
     * Display the specified customer profile and order history.
     */
    public function show(User $customer): View
    {
        if (! $customer->isCustomer()) {
            abort(404);
        }

        $customer->load([
            'addresses',
            'orders' => fn ($query) => $query->withCount('items')->orderByDesc('placed_at')->orderByDesc('id'),
        ]);

        $totalSpent = (float) $customer->orders()
            ->where('payment_status', Order::PAYMENT_PAID)
            ->where('order_status', '!=', Order::STATUS_CANCELLED)
            ->sum('total_amount');

        return view('admin.customers.show', [
            'customer' => $customer,
            'totalSpent' => $totalSpent,
        ]);
    }

    /**
     * Toggle a customer's active/inactive status.
     */
    public function toggleStatus(User $customer): RedirectResponse
    {
        if (! $customer->isCustomer()) {
            abort(404);
        }

        $customer->status = $customer->status === User::STATUS_ACTIVE
            ? User::STATUS_INACTIVE
            : User::STATUS_ACTIVE;
        $customer->save();

        return back()->with('success', "Customer '{$customer->name}' status changed to ".ucfirst($customer->status).'.');
    }

    /**
     * Soft-delete a customer record so historical financial/order records remain intact.
     */
    public function destroy(User $customer): RedirectResponse
    {
        if (! $customer->isCustomer()) {
            abort(404);
        }

        $customer->delete();

        return redirect()->route('admin.customers.index')
            ->with('success', "Customer '{$customer->name}' has been archived (soft-deleted).");
    }
}
