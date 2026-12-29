@extends('layouts.app')

@section('meta_title', 'My Orders | ShoeStore')

@section('content')
<div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
    <!-- Breadcrumbs -->
    <nav class="mb-6 flex items-center gap-2 text-xs font-medium text-gray-500">
        <a href="{{ route('home') }}" class="hover:text-primary">Home</a>
        <span>/</span>
        <a href="{{ route('account.index') }}" class="hover:text-primary">My Account</a>
        <span>/</span>
        <span class="font-semibold text-gray-900">My Orders</span>
    </nav>

    <div class="flex flex-col gap-8 lg:flex-row">
        <x-account-sidebar />

        <div class="min-w-0 flex-1 space-y-6">
            <!-- Header & Status Filter Pills -->
            <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-2xs">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h1 class="text-2xl font-extrabold text-gray-900">My Orders</h1>
                        <p class="mt-0.5 text-sm text-gray-500">Track your shoe and slipper deliveries or view past invoices.</p>
                    </div>
                    <a
                        href="{{ route('products.index') }}"
                        class="inline-flex items-center justify-center rounded-xl bg-gray-900 px-4 py-2.5 text-xs font-bold text-white hover:bg-gray-800 transition w-fit"
                    >
                        Shop More Shoes
                    </a>
                </div>

                @php
                    $tabs = [
                        '' => 'All Orders',
                        'pending' => 'Pending',
                        'confirmed' => 'Confirmed',
                        'processing' => 'Processing',
                        'shipped' => 'Shipped',
                        'delivered' => 'Delivered',
                        'cancelled' => 'Cancelled',
                    ];
                @endphp

                <div class="mt-5 flex flex-wrap gap-2 border-t border-gray-100 pt-4">
                    @foreach ($tabs as $key => $label)
                        @php
                            $active = $statusFilter === $key;
                        @endphp
                        <a
                            href="{{ route('orders.index', $key !== '' ? ['status' => $key] : []) }}"
                            class="rounded-full px-3.5 py-1.5 text-xs font-bold transition {{ $active ? 'bg-primary text-white shadow-2xs' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}"
                        >
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
            </div>

            <!-- Orders List -->
            @if ($orders->isEmpty())
                <div class="rounded-2xl border border-gray-200 bg-white p-12 text-center shadow-2xs">
                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-gray-100 text-gray-400">
                        <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                        </svg>
                    </div>
                    <h2 class="mt-4 text-lg font-extrabold text-gray-900">No orders found</h2>
                    <p class="mt-1 text-sm text-gray-500">
                        {{ $statusFilter !== '' ? "You don't have any {$statusFilter} orders right now." : "You haven't placed any orders yet." }}
                    </p>
                    <a
                        href="{{ route('products.index') }}"
                        class="mt-5 inline-flex items-center rounded-xl bg-primary px-6 py-3 text-sm font-bold text-white hover:bg-red-700 transition"
                    >
                        Start Shopping
                    </a>
                </div>
            @else
                <div class="space-y-4">
                    @foreach ($orders as $order)
                        <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xs transition hover:border-gray-300">
                            <!-- Order Card Top Bar -->
                            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-gray-100 bg-gray-50/70 px-6 py-3.5 text-xs">
                                <div class="flex flex-wrap items-center gap-6">
                                    <div>
                                        <span class="block font-bold uppercase tracking-wider text-gray-400">Order #</span>
                                        <a href="{{ route('orders.show', $order->order_number) }}" class="font-extrabold text-gray-900 hover:text-primary">
                                            {{ $order->order_number }}
                                        </a>
                                    </div>
                                    <div>
                                        <span class="block font-bold uppercase tracking-wider text-gray-400">Date Placed</span>
                                        <span class="font-semibold text-gray-700">{{ ($order->placed_at ?? $order->created_at)->format('d M Y') }}</span>
                                    </div>
                                    <div>
                                        <span class="block font-bold uppercase tracking-wider text-gray-400">Total Amount</span>
                                        <span class="font-extrabold text-gray-900">₹{{ number_format((float) $order->total_amount, 0) }}</span>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2">
                                    <x-status-badge :status="$order->order_status" />
                                    <x-status-badge :status="$order->payment_status" />
                                </div>
                            </div>

                            <!-- Order Card Body -->
                            <div class="flex flex-col justify-between gap-4 p-6 sm:flex-row sm:items-center">
                                <div class="space-y-3 flex-1">
                                    @foreach ($order->items->take(3) as $item)
                                        <div class="flex items-center gap-3.5">
                                            <img
                                                src="{{ $item->product?->primaryImageUrl() ?? 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=300&q=80' }}"
                                                alt="{{ $item->product_name }}"
                                                class="h-14 w-16 shrink-0 rounded-lg border border-gray-100 bg-gray-50 object-cover"
                                            >
                                            <div class="min-w-0">
                                                <p class="truncate text-sm font-bold text-gray-900">{{ $item->product_name }}</p>
                                                <p class="text-xs text-gray-500">
                                                    Size: <span class="font-semibold text-gray-700">{{ $item->size }}</span>
                                                    &bull; Qty: <span class="font-semibold text-gray-700">{{ $item->quantity }}</span>
                                                    &bull; ₹{{ number_format((float) $item->subtotal, 0) }}
                                                </p>
                                            </div>
                                        </div>
                                    @endforeach

                                    @if ($order->items->count() > 3)
                                        <p class="text-xs font-semibold text-gray-500">
                                            + {{ $order->items->count() - 3 }} more {{ Str::plural('item', $order->items->count() - 3) }}
                                        </p>
                                    @endif
                                </div>

                                <!-- Order Card Actions -->
                                <div class="flex flex-wrap sm:flex-col items-stretch sm:items-end gap-2 shrink-0">
                                    <a
                                        href="{{ route('orders.show', $order->order_number) }}"
                                        class="inline-flex items-center justify-center rounded-xl border border-gray-300 bg-white px-4 py-2 text-xs font-bold text-gray-800 hover:border-primary hover:text-primary transition"
                                    >
                                        View Order Details
                                    </a>

                                    @if ($order->payment_status !== 'paid' && $order->payment?->payment_method === 'razorpay' && $order->order_status !== 'cancelled')
                                        <a
                                            href="{{ route('payment.checkout', $order->order_number) }}"
                                            class="inline-flex items-center justify-center rounded-xl bg-primary px-4 py-2 text-xs font-bold text-white hover:bg-red-700 transition"
                                        >
                                            Complete Payment
                                        </a>
                                    @endif

                                    @if (in_array($order->order_status, ['pending', 'confirmed'], true))
                                        <form
                                            action="{{ route('orders.cancel', $order->order_number) }}"
                                            method="POST"
                                            onsubmit="return confirm('Are you sure you want to cancel Order #{{ $order->order_number }}?');"
                                        >
                                            @csrf
                                            @method('PATCH')
                                            <button
                                                type="submit"
                                                class="w-full rounded-xl border border-red-200 bg-red-50 px-4 py-2 text-xs font-bold text-red-700 hover:bg-red-100 transition"
                                            >
                                                Cancel Order
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="mt-6">
                    {{ $orders->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

