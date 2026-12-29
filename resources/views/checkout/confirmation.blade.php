@extends('layouts.app')

@section('meta_title', 'Order Confirmed — #' . $order->order_number . ' | ShoeStore')

@section('content')
<div class="mx-auto max-w-4xl px-4 py-10 sm:px-6 lg:px-8">
    <!-- Order Confirmation Card (Matching Order Confirmation Page Mockup) -->
    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xs">
        <!-- Top Confirmation Banner -->
        <div class="border-b border-gray-100 bg-emerald-50/60 px-6 py-8 text-center sm:px-10">
            <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-emerald-600 text-white shadow-md">
                <svg class="h-9 w-9" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
            </div>
            <h1 class="mt-4 text-2xl font-extrabold text-gray-900 sm:text-3xl">Thank You for Your Order!</h1>
            <p class="mt-1.5 text-sm text-gray-600">
                Your order <span class="font-bold text-gray-900">#{{ $order->order_number }}</span> has been placed successfully.
            </p>
        </div>

        <!-- Key Order Metadata Grid -->
        <div class="grid grid-cols-2 gap-4 border-b border-gray-100 bg-gray-50/50 px-6 py-4 sm:grid-cols-4 text-xs">
            <div>
                <p class="font-bold uppercase tracking-wider text-gray-400">Order Number</p>
                <p class="mt-1 font-extrabold text-gray-900">#{{ $order->order_number }}</p>
            </div>
            <div>
                <p class="font-bold uppercase tracking-wider text-gray-400">Placed On</p>
                <p class="mt-1 font-semibold text-gray-800">{{ ($order->placed_at ?? $order->created_at)->format('d M Y, h:i A') }}</p>
            </div>
            <div>
                <p class="font-bold uppercase tracking-wider text-gray-400">Payment Method</p>
                <p class="mt-1 font-semibold text-gray-800 uppercase">
                    {{ $order->payment?->payment_method === 'cod' ? 'Cash on Delivery' : 'Razorpay Online' }}
                </p>
            </div>
            <div>
                <p class="font-bold uppercase tracking-wider text-gray-400">Order Status</p>
                <div class="mt-1 flex flex-wrap items-center gap-1.5">
                    <x-status-badge :status="$order->order_status" />
                    <x-status-badge :status="$order->payment_status" />
                </div>
            </div>
        </div>

        <div class="p-6 sm:p-8 space-y-8">
            <!-- Ordered Items List -->
            <div>
                <h2 class="text-base font-extrabold text-gray-900 mb-4">Ordered Items ({{ $order->items->sum('quantity') }})</h2>
                <div class="divide-y divide-gray-100 rounded-xl border border-gray-200">
                    @foreach ($order->items as $item)
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-4">
                            <div class="flex items-center gap-4">
                                <img
                                    src="{{ $item->product?->primaryImageUrl() ?? 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=300&q=80' }}"
                                    alt="{{ $item->product_name }}"
                                    class="h-16 w-20 shrink-0 rounded-lg border border-gray-100 bg-gray-50 object-cover"
                                >
                                <div>
                                    <p class="text-sm font-bold text-gray-900">{{ $item->product_name }}</p>
                                    <p class="mt-0.5 text-xs text-gray-500">
                                        Size: <span class="font-semibold text-gray-700">{{ $item->size }}</span>
                                        &bull; SKU: <span class="font-mono text-gray-600">{{ $item->sku }}</span>
                                    </p>
                                    <p class="mt-0.5 text-xs text-gray-500">
                                        ₹{{ number_format((float) $item->price, 0) }} &times; {{ $item->quantity }}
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

            <!-- Shipping Address & Payment Breakdown -->
            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <!-- Shipping Address Box -->
                <div class="rounded-xl border border-gray-200 bg-gray-50/40 p-5">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-gray-400">Shipping Address</h3>
                    <p class="mt-2 text-sm font-extrabold text-gray-900">{{ $order->shipping_name }}</p>
                    <p class="mt-0.5 text-xs font-medium text-gray-600">Phone: {{ $order->shipping_phone }}</p>
                    <p class="mt-2 text-xs leading-relaxed text-gray-600">
                        {{ $order->shipping_address }}<br>
                        {{ $order->shipping_city }}, {{ $order->shipping_state }} - {{ $order->shipping_pincode }}<br>
                        {{ $order->shipping_country }}
                    </p>
                    @if ($order->payment?->transaction_id)
                        <div class="mt-4 border-t border-gray-200 pt-3">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Transaction Reference</span>
                            <p class="mt-0.5 font-mono text-xs font-semibold text-gray-800">{{ $order->payment->transaction_id }}</p>
                        </div>
                    @endif
                </div>

                <!-- Price Summary Box -->
                <div class="rounded-xl border border-gray-200 bg-gray-50/40 p-5">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-gray-400">Payment Summary</h3>
                    <div class="mt-3 space-y-2.5 text-sm">
                        <div class="flex justify-between text-gray-600">
                            <span>Subtotal</span>
                            <span class="font-semibold text-gray-900">₹{{ number_format((float) $order->subtotal, 0) }}</span>
                        </div>

                        @if ((float) $order->discount > 0)
                            <div class="flex justify-between text-emerald-600">
                                <span>Discount Savings</span>
                                <span class="font-semibold">-₹{{ number_format((float) $order->discount, 0) }}</span>
                            </div>
                        @endif

                        <div class="flex justify-between text-gray-600">
                            <span>Shipping</span>
                            <span class="font-semibold text-gray-900">
                                @if ((float) $order->shipping_amount <= 0)
                                    <span class="text-emerald-600">FREE</span>
                                @else
                                    ₹{{ number_format((float) $order->shipping_amount, 0) }}
                                @endif
                            </span>
                        </div>

                        <div class="flex justify-between border-t border-gray-200 pt-3 text-base font-extrabold text-gray-900">
                            <span>Total Amount</span>
                            <span class="text-primary">₹{{ number_format((float) $order->total_amount, 0) }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex flex-col sm:flex-row items-center justify-center gap-4 border-t border-gray-100 pt-6">
                <a
                    href="{{ route('orders.index') }}"
                    class="w-full sm:w-auto inline-flex items-center justify-center rounded-xl bg-gray-900 px-6 py-3 text-sm font-bold text-white hover:bg-gray-800 transition"
                >
                    View My Orders
                </a>

                <button
                    type="button"
                    onclick="window.print()"
                    class="w-full sm:w-auto inline-flex items-center justify-center rounded-xl border border-gray-300 bg-white px-6 py-3 text-sm font-bold text-gray-700 hover:bg-gray-50 transition"
                >
                    Print Invoice
                </button>

                <a
                    href="{{ route('products.index') }}"
                    class="w-full sm:w-auto inline-flex items-center justify-center rounded-xl bg-primary px-6 py-3 text-sm font-bold text-white hover:bg-red-700 transition"
                >
                    Continue Shopping
                </a>
            </div>
        </div>
    </div>
</div>
@endsection

