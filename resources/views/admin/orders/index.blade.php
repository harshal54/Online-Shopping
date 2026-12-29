@extends('admin.layouts.app')

@section('title', 'Orders')

@section('content')
<!-- Status Filter Tabs (Matching Orders Management Admin Mockup) -->
@php
    $tabs = [
        '' => 'All',
        'pending' => 'Pending',
        'processing' => 'Processing',
        'shipped' => 'Shipped',
        'delivered' => 'Delivered',
        'cancelled' => 'Cancelled',
    ];
@endphp

<div class="mb-6 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
    <div class="flex flex-wrap items-center gap-2 border-b border-gray-200 pb-2 lg:border-b-0 lg:pb-0">
        @foreach ($tabs as $statusKey => $label)
            <a
                href="{{ route('admin.orders.index', array_filter(['status' => $statusKey, 'search' => request('search'), 'payment_status' => request('payment_status')])) }}"
                class="rounded-lg px-3.5 py-1.5 text-xs font-bold transition {{ $currentStatus === $statusKey ? 'bg-admin text-white shadow-2xs' : 'bg-white text-gray-600 hover:bg-gray-100 border border-gray-200' }}"
            >
                {{ $label }}
            </a>
        @endforeach
    </div>

    <!-- Search & Payment Filter -->
    <form action="{{ route('admin.orders.index') }}" method="GET" class="flex flex-wrap items-center gap-2.5">
        @if ($currentStatus !== '')
            <input type="hidden" name="status" value="{{ $currentStatus }}">
        @endif

        <input
            type="search"
            name="search"
            value="{{ request('search') }}"
            placeholder="Search Order ID or Customer..."
            class="w-56 rounded-lg border border-gray-300 bg-white px-3.5 py-1.5 text-sm text-gray-900 focus:border-admin focus:outline-none"
        >

        <select name="payment_status" class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-sm text-gray-700 focus:border-admin focus:outline-none">
            <option value="">All Payments</option>
            <option value="paid" @selected($currentPaymentStatus === 'paid')>Paid</option>
            <option value="pending" @selected($currentPaymentStatus === 'pending')>Pending</option>
            <option value="failed" @selected($currentPaymentStatus === 'failed')>Failed</option>
            <option value="refunded" @selected($currentPaymentStatus === 'refunded')>Refunded</option>
        </select>

        <button type="submit" class="rounded-lg bg-slate-800 px-3.5 py-1.5 text-sm font-semibold text-white hover:bg-slate-700">
            Search
        </button>
    </form>
</div>

<!-- Orders Table -->
<div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-2xs">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 bg-gray-50 text-xs uppercase text-gray-500">
                <tr>
                    <th class="px-5 py-3.5 font-semibold">Order ID</th>
                    <th class="px-5 py-3.5 font-semibold">Customer</th>
                    <th class="px-5 py-3.5 font-semibold">Date</th>
                    <th class="px-5 py-3.5 font-semibold">Amount</th>
                    <th class="px-5 py-3.5 font-semibold">Payment</th>
                    <th class="px-5 py-3.5 font-semibold">Status</th>
                    <th class="px-5 py-3.5 font-semibold text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($orders as $order)
                    <tr class="hover:bg-gray-50/70">
                        <td class="px-5 py-3.5 font-bold text-admin">
                            <a href="{{ route('admin.orders.show', $order) }}" class="hover:underline">
                                #{{ $order->order_number }}
                            </a>
                        </td>
                        <td class="px-5 py-3.5">
                            <div class="font-semibold text-gray-900">{{ $order->shipping_name }}</div>
                            <div class="text-xs text-gray-400">{{ $order->user?->email }}</div>
                        </td>
                        <td class="px-5 py-3.5 text-gray-600">
                            {{ ($order->placed_at ?? $order->created_at)?->format('d M Y') }}
                        </td>
                        <td class="px-5 py-3.5 font-bold text-gray-900">
                            ₹{{ number_format((float) $order->total_amount, 0) }}
                            <span class="block text-xs font-normal text-gray-400">{{ $order->items_count }} {{ Str::plural('item', $order->items_count) }}</span>
                        </td>
                        <td class="px-5 py-3.5">
                            <x-status-badge :status="$order->payment_status" />
                        </td>
                        <td class="px-5 py-3.5">
                            <x-status-badge :status="$order->order_status" />
                        </td>
                        <td class="px-5 py-3.5 text-right">
                            <a href="{{ route('admin.orders.show', $order) }}" class="inline-flex items-center gap-1 rounded-lg border border-blue-200 bg-blue-50 px-3 py-1.5 text-xs font-semibold text-admin hover:bg-blue-100">
                                View / Manage
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-5 py-10 text-center text-gray-400">No orders found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($orders->hasPages())
        <div class="border-t border-gray-100 px-5 py-3">
            {{ $orders->links() }}
        </div>
    @endif
</div>
@endsection

