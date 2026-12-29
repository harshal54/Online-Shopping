@extends('layouts.app')

@section('meta_title', 'Order #' . $order->order_number . ' Details | ShoeStore')

@section('content')
<div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
    <!-- Breadcrumbs -->
    <nav class="mb-6 flex items-center gap-2 text-xs font-medium text-gray-500">
        <a href="{{ route('home') }}" class="hover:text-primary">Home</a>
        <span>/</span>
        <a href="{{ route('orders.index') }}" class="hover:text-primary">My Orders</a>
        <span>/</span>
        <span class="font-semibold text-gray-900">#{{ $order->order_number }}</span>
    </nav>

    <div class="flex flex-col gap-8 lg:flex-row">
        <x-account-sidebar />

        <div class="min-w-0 flex-1 space-y-6">
            <!-- Order Header Card -->
            <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-2xs">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-gray-100 pb-5">
                    <div>
                        <div class="flex flex-wrap items-center gap-2.5">
                            <h1 class="text-xl font-extrabold text-gray-900 sm:text-2xl">
                                Order #{{ $order->order_number }}
                            </h1>
                            <x-status-badge :status="$order->order_status" />
                            <x-status-badge :status="$order->payment_status" />
                        </div>
                        <p class="mt-1 text-xs text-gray-500">
                            Placed on {{ ($order->placed_at ?? $order->created_at)->format('d M Y, h:i A') }}
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5">
                        @if ($order->payment_status !== 'paid' && $order->payment?->payment_method === 'razorpay' && $order->order_status !== 'cancelled')
                            <a
                                href="{{ route('payment.checkout', $order->order_number) }}"
                                class="rounded-xl bg-primary px-4 py-2.5 text-xs font-bold text-white shadow-2xs hover:bg-red-700 transition"
                            >
                                Pay Now (₹{{ number_format((float) $order->total_amount, 0) }})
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
                                    class="rounded-xl border border-red-200 bg-red-50 px-4 py-2.5 text-xs font-bold text-red-700 hover:bg-red-100 transition"
                                >
                                    Cancel Order
                                </button>
                            </form>
                        @endif

                        <button
                            type="button"
                            onclick="window.print()"
                            class="rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-xs font-bold text-gray-700 hover:bg-gray-50 transition"
                        >
                            Print Invoice
                        </button>
                    </div>
                </div>

                <!-- Order Tracking Timeline -->
                @php
                    $steps = [
                        'pending' => 'Order Placed',
                        'confirmed' => 'Order Confirmed',
                        'processing' => 'Packed & Processing',
                        'shipped' => 'Out for Delivery',
                        'delivered' => 'Delivered',
                    ];
                    $statusOrder = array_keys($steps);
                    $currentIndex = array_search($order->order_status, $statusOrder, true);
                @endphp

                <div class="mt-6">
                    @if ($order->order_status === 'cancelled')
                        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm font-semibold text-red-800">
                            This order was cancelled. If you had already completed an online payment, your refund has been initiated.
                        </div>
                    @else
                        <h2 class="text-xs font-bold uppercase tracking-wider text-gray-400 mb-4">Order Tracking Status</h2>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-5">
                            @foreach ($steps as $stepKey => $stepLabel)
                                @php
                                    $stepIndex = array_search($stepKey, $statusOrder, true);
                                    $isDone = $currentIndex !== false && $stepIndex <= $currentIndex;
                                    $isCurrent = $order->order_status === $stepKey;
                                @endphp
                                <div class="rounded-xl border p-3.5 {{ $isCurrent ? 'border-primary bg-red-50/40' : ($isDone ? 'border-emerald-200 bg-emerald-50/40' : 'border-gray-200 bg-gray-50/50') }}">
                                    <div class="flex items-center gap-2">
                                        <span class="flex h-6 w-6 items-center justify-center rounded-full text-xs font-extrabold {{ $isDone ? 'bg-emerald-600 text-white' : 'bg-gray-200 text-gray-500' }}">
                                            @if ($isDone)
                                                &#10003;
                                            @else
                                                {{ $stepIndex + 1 }}
                                            @endif
                                        </span>
                                        <span class="text-xs font-bold {{ $isDone ? 'text-gray-900' : 'text-gray-400' }}">
                                            {{ $stepLabel }}
                                        </span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <!-- Ordered Items Table Card -->
            <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-2xs">
                <h2 class="text-base font-extrabold text-gray-900 mb-4">
                    Items in Your Order ({{ $order->items->sum('quantity') }})
                </h2>

                <div class="divide-y divide-gray-100">
                    @foreach ($order->items as $item)
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 py-4 first:pt-0 last:pb-0">
                            <div class="flex items-center gap-4">
                                <img
                                    src="{{ $item->product?->primaryImageUrl() ?? 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=300&q=80' }}"
                                    alt="{{ $item->product_name }}"
                                    class="h-16 w-20 shrink-0 rounded-xl border border-gray-100 bg-gray-50 object-cover"
                                >
                                <div>
                                    @if ($item->product)
                                        <a href="{{ route('products.show', $item->product->slug) }}" class="text-sm font-bold text-gray-900 hover:text-primary">
                                            {{ $item->product_name }}
                                        </a>
                                    @else
                                        <p class="text-sm font-bold text-gray-900">{{ $item->product_name }}</p>
                                    @endif
                                    <p class="mt-0.5 text-xs text-gray-500">
                                        Shoe Size: <span class="font-semibold text-gray-800">{{ $item->size }}</span>
                                        &bull; SKU: <span class="font-mono text-gray-600">{{ $item->sku }}</span>
                                    </p>
                                    <p class="mt-0.5 text-xs text-gray-500">
                                        Unit Price: ₹{{ number_format((float) $item->price, 0) }} &times; {{ $item->quantity }}
                                    </p>
                                </div>
                            </div>

                            <div class="text-left sm:text-right">
                                <p class="text-sm font-extrabold text-gray-900">₹{{ number_format((float) $item->subtotal, 0) }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Shipping Address, Payment Details & Price Breakdown -->
            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <!-- Shipping & Payment Info -->
                <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-2xs space-y-5">
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-gray-400">Delivery Address</h3>
                        <p class="mt-2 text-sm font-extrabold text-gray-900">{{ $order->shipping_name }}</p>
                        <p class="mt-0.5 text-xs font-medium text-gray-600">Phone: {{ $order->shipping_phone }}</p>
                        <p class="mt-2 text-xs leading-relaxed text-gray-600">
                            {{ $order->shipping_address }}<br>
                            {{ $order->shipping_city }}, {{ $order->shipping_state }} - {{ $order->shipping_pincode }}<br>
                            {{ $order->shipping_country }}
                        </p>
                    </div>

                    <div class="border-t border-gray-100 pt-4">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-gray-400">Payment Information</h3>
                        <div class="mt-2 space-y-1 text-xs text-gray-600">
                            <p>
                                <span class="font-semibold text-gray-800">Method:</span>
                                {{ $order->payment?->payment_method === 'cod' ? 'Cash on Delivery (COD)' : 'Online via Razorpay' }}
                            </p>
                            @if ($order->payment?->transaction_id)
                                <p>
                                    <span class="font-semibold text-gray-800">Transaction ID:</span>
                                    <span class="font-mono">{{ $order->payment->transaction_id }}</span>
                                </p>
                            @endif
                            @if ($order->payment?->paid_at)
                                <p>
                                    <span class="font-semibold text-gray-800">Paid At:</span>
                                    {{ $order->payment->paid_at->format('d M Y, h:i A') }}
                                </p>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Order Total Breakdown -->
                <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-2xs">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-gray-400">Order Summary</h3>
                    <div class="mt-4 space-y-3 text-sm">
                        <div class="flex justify-between text-gray-600">
                            <span>Items Subtotal</span>
                            <span class="font-semibold text-gray-900">₹{{ number_format((float) $order->subtotal, 0) }}</span>
                        </div>

                        @if ((float) $order->discount > 0)
                            <div class="flex justify-between text-emerald-600">
                                <span>Discount Savings</span>
                                <span class="font-semibold">-₹{{ number_format((float) $order->discount, 0) }}</span>
                            </div>
                        @endif

                        <div class="flex justify-between text-gray-600">
                            <span>Shipping Fee</span>
                            <span class="font-semibold text-gray-900">
                                @if ((float) $order->shipping_amount <= 0)
                                    <span class="text-emerald-600">FREE</span>
                                @else
                                    ₹{{ number_format((float) $order->shipping_amount, 0) }}
                                @endif
                            </span>
                        </div>

                        <div class="flex justify-between border-t border-gray-100 pt-3 text-lg font-extrabold text-gray-900">
                            <span>Grand Total</span>
                            <span class="text-primary">₹{{ number_format((float) $order->total_amount, 0) }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

