<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentController extends Controller
{
    /**
     * Display the admin payments management table with method/status filters and KPI cards.
     */
    public function index(Request $request): View
    {
        $search = trim($request->string('search')->value());
        $status = $request->string('status')->value();
        $method = $request->string('method')->value();

        $payments = Payment::query()
            ->with(['order', 'user'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('transaction_id', 'like', "%{$search}%")
                        ->orWhere('razorpay_order_id', 'like', "%{$search}%")
                        ->orWhere('razorpay_payment_id', 'like', "%{$search}%")
                        ->orWhereHas('order', function ($orderQuery) use ($search): void {
                            $orderQuery->where('order_number', 'like', "%{$search}%");
                        })
                        ->orWhereHas('user', function ($userQuery) use ($search): void {
                            $userQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                        });
                });
            })
            ->when($status !== '', function ($query) use ($status): void {
                $query->where('status', $status);
            })
            ->when($method !== '', function ($query) use ($method): void {
                $query->where('payment_method', $method);
            })
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $totalCollected = (float) Payment::query()
            ->where('status', Payment::STATUS_PAID)
            ->sum('amount');

        $razorpayCollected = (float) Payment::query()
            ->where('status', Payment::STATUS_PAID)
            ->where('payment_method', 'razorpay')
            ->sum('amount');

        $pendingAmount = (float) Payment::query()
            ->where('status', Payment::STATUS_PENDING)
            ->sum('amount');

        $failedOrRefundedCount = Payment::query()
            ->whereIn('status', [Payment::STATUS_FAILED, Payment::STATUS_REFUNDED])
            ->count();

        return view('admin.payments.index', [
            'payments' => $payments,
            'totalCollected' => $totalCollected,
            'razorpayCollected' => $razorpayCollected,
            'pendingAmount' => $pendingAmount,
            'failedOrRefundedCount' => $failedOrRefundedCount,
            'currentStatus' => $status,
            'currentMethod' => $method,
        ]);
    }
}
