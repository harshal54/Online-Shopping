@extends('admin.layouts.app')

@section('title', 'Payments Management')
@section('page_title', 'Payments & Transactions')

@section('content')
<div class="space-y-6">
    <!-- Payment KPI Summary Cards -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
            <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Total Collected</span>
            <p class="mt-2 text-2xl font-extrabold text-emerald-600">₹{{ number_format($totalCollected, 0) }}</p>
            <p class="mt-1 text-xs text-slate-500">All verified paid transactions</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
            <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Razorpay Online Revenue</span>
            <p class="mt-2 text-2xl font-extrabold text-admin">₹{{ number_format($razorpayCollected, 0) }}</p>
            <p class="mt-1 text-xs text-slate-500">UPI, Cards &amp; NetBanking</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
            <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Pending Collection</span>
            <p class="mt-2 text-2xl font-extrabold text-amber-600">₹{{ number_format($pendingAmount, 0) }}</p>
            <p class="mt-1 text-xs text-slate-500">Unpaid COD &amp; pending orders</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
            <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Failed / Refunded</span>
            <p class="mt-2 text-2xl font-extrabold text-red-600">{{ $failedOrRefundedCount }}</p>
            <p class="mt-1 text-xs text-slate-500">Declined or refunded payments</p>
        </div>
    </div>

    <!-- Search & Filter Bar -->
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
        <form action="{{ route('admin.payments.index') }}" method="GET" class="grid grid-cols-1 gap-4 sm:grid-cols-4">
            <div class="sm:col-span-2">
                <input
                    type="search"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="Search by Transaction ID, Razorpay ID, Order #, Customer..."
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-admin focus:outline-none"
                >
            </div>

            <div>
                <select
                    name="method"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-admin focus:outline-none"
                >
                    <option value="">All Payment Methods</option>
                    <option value="razorpay" {{ $currentMethod === 'razorpay' ? 'selected' : '' }}>Razorpay Online</option>
                    <option value="cod" {{ $currentMethod === 'cod' ? 'selected' : '' }}>Cash on Delivery (COD)</option>
                </select>
            </div>

            <div class="flex gap-2">
                <select
                    name="status"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-admin focus:outline-none"
                >
                    <option value="">All Statuses</option>
                    <option value="paid" {{ $currentStatus === 'paid' ? 'selected' : '' }}>Paid</option>
                    <option value="pending" {{ $currentStatus === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="failed" {{ $currentStatus === 'failed' ? 'selected' : '' }}>Failed</option>
                    <option value="refunded" {{ $currentStatus === 'refunded' ? 'selected' : '' }}>Refunded</option>
                </select>
                <button
                    type="submit"
                    class="rounded-xl bg-admin px-4 py-2 text-xs font-bold text-white hover:bg-blue-700 transition"
                >
                    Filter
                </button>
            </div>
        </form>
    </div>

    <!-- Payments Table -->
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xs">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">Transaction / Gateway Ref</th>
                        <th class="px-5 py-3.5">Order #</th>
                        <th class="px-5 py-3.5">Customer</th>
                        <th class="px-5 py-3.5">Method</th>
                        <th class="px-5 py-3.5">Amount</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5">Date</th>
                        <th class="px-5 py-3.5 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse ($payments as $payment)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-4">
                                <p class="font-mono font-bold text-slate-900">{{ $payment->transaction_id ?: '—' }}</p>
                                @if ($payment->razorpay_order_id)
                                    <p class="mt-0.5 font-mono text-[11px] text-slate-500">RZP: {{ $payment->razorpay_order_id }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-4 font-bold text-slate-900">
                                @if ($payment->order)
                                    <a href="{{ route('admin.orders.show', $payment->order) }}" class="text-admin hover:underline">
                                        #{{ $payment->order->order_number }}
                                    </a>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <p class="font-semibold text-slate-900">{{ $payment->user?->name ?? $payment->order?->shipping_name ?? 'Guest' }}</p>
                                <p class="text-slate-500">{{ $payment->user?->email }}</p>
                            </td>
                            <td class="px-5 py-4 uppercase font-bold text-slate-700">
                                {{ $payment->payment_method }}
                            </td>
                            <td class="px-5 py-4 font-extrabold text-slate-900">
                                ₹{{ number_format((float) $payment->amount, 0) }}
                            </td>
                            <td class="px-5 py-4">
                                <x-status-badge :status="$payment->status" />
                            </td>
                            <td class="px-5 py-4 text-slate-600">
                                {{ ($payment->paid_at ?? $payment->created_at)->format('d M Y, h:i A') }}
                            </td>
                            <td class="px-5 py-4 text-right">
                                @if ($payment->order)
                                    <a
                                        href="{{ route('admin.orders.show', $payment->order) }}"
                                        class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 font-bold text-slate-700 hover:border-admin hover:text-admin"
                                    >
                                        View Order
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-10 text-center text-sm text-slate-500">
                                No payment transactions found matching your filter criteria.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($payments->hasPages())
            <div class="border-t border-slate-100 px-5 py-4">
                {{ $payments->links() }}
            </div>
        @endif
    </div>
</div>
@endsection

