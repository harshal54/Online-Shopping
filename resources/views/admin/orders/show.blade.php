@extends('admin.layouts.app')

@section('title', 'Order #'.$order->order_number)

@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-4">
    <div>
        <a href="{{ route('admin.orders.index') }}" class="text-xs font-semibold text-admin hover:underline">&larr; Back to Orders</a>
        <div class="mt-1 flex items-center gap-3">
            <h2 class="text-xl font-extrabold text-gray-900">Order #{{ $order->order_number }}</h2>
            <x-status-badge :status="$order->order_status" />
            <x-status-badge :status="$order->payment_status" :label="'Payment: '.ucfirst($order->payment_status)" />
        </div>
        <p class="mt-0.5 text-xs text-gray-500">Placed on {{ ($order->placed_at ?? $order->created_at)?->format('d M Y, h:i A') }}</p>
    </div>

    <!-- Update Order & Payment Status Form -->
    <form action="{{ route('admin.orders.status', $order) }}" method="POST" class="flex flex-wrap items-center gap-2.5 rounded-xl border border-gray-200 bg-white p-3 shadow-2xs">
        @csrf
        @method('PATCH')

        <div>
            <label class="block text-[10px] font-bold uppercase text-gray-400">Order Status</label>
            <select name="order_status" class="mt-0.5 rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-900 focus:border-admin focus:outline-none">
                @foreach (['pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled'] as $st)
                    <option value="{{ $st }}" @selected($order->order_status === $st)>{{ ucfirst($st) }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-[10px] font-bold uppercase text-gray-400">Payment Status</label>
            <select name="payment_status" class="mt-0.5 rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-900 focus:border-admin focus:outline-none">
                @foreach (['pending', 'paid', 'failed', 'refunded'] as $pst)
                    <option value="{{ $pst }}" @selected($order->payment_status === $pst)>{{ ucfirst($pst) }}</option>
                @endforeach
            </select>
        </div>

        <div class="pt-3.5">
            <button type="submit" class="rounded-lg bg-admin px-4 py-1.5 text-xs font-semibold text-white hover:bg-blue-700">
                Update Status
            </button>
        </div>
    </form>
</div>

<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <!-- Order Items Table -->
    <div class="lg:col-span-2 rounded-xl border border-gray-200 bg-white p-6 shadow-2xs">
        <h3 class="text-base font-bold text-gray-900 border-b border-gray-100 pb-3">Ordered Items</h3>

        <div class="mt-4 divide-y divide-gray-100">
            @foreach ($order->items as $item)
                <div class="flex items-center justify-between py-3.5 gap-4">
                    <div class="flex items-center gap-3.5">
                        <img
                            src="{{ $item->product?->primaryImageUrl() ?? 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=400&q=80' }}"
                            alt="{{ $item->product_name }}"
                            class="h-14 w-16 rounded-lg border border-gray-200 object-cover"
                        >
                        <div>
                            <p class="font-bold text-gray-900">{{ $item->product_name }}</p>
                            <p class="text-xs text-gray-500">
                                Size: <span class="font-semibold text-gray-800">{{ $item->size }}</span>
                                &bull; SKU: {{ $item->sku }}
                            </p>
                            <p class="text-xs text-gray-500">₹{{ number_format((float) $item->price, 0) }} &times; {{ $item->quantity }}</p>
                        </div>
                    </div>
                    <div class="text-right font-bold text-gray-900">
                        ₹{{ number_format((float) $item->subtotal, 0) }}
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-4 border-t border-gray-100 pt-4 space-y-2 text-sm">
            <div class="flex justify-between text-gray-600">
                <span>Subtotal</span>
                <span>₹{{ number_format((float) $order->subtotal, 0) }}</span>
            </div>
            <div class="flex justify-between text-gray-600">
                <span>Discount</span>
                <span>-₹{{ number_format((float) $order->discount, 0) }}</span>
            </div>
            <div class="flex justify-between text-gray-600">
                <span>Shipping</span>
                <span>{{ (float) $order->shipping_amount > 0 ? '₹'.number_format((float) $order->shipping_amount, 0) : '₹0 (Free)' }}</span>
            </div>
            <div class="flex justify-between border-t border-gray-100 pt-2.5 text-base font-extrabold text-gray-900">
                <span>Total Amount</span>
                <span>₹{{ number_format((float) $order->total_amount, 0) }}</span>
            </div>
        </div>
    </div>

    <!-- Customer, Shipping & Payment Details -->
    <div class="space-y-6">
        <!-- Customer Info -->
        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-2xs">
            <h3 class="text-base font-bold text-gray-900 border-b border-gray-100 pb-3">Customer Information</h3>
            <div class="mt-3 space-y-1.5 text-sm">
                <p class="font-semibold text-gray-900">{{ $order->user?->name ?? $order->shipping_name }}</p>
                <p class="text-gray-600">{{ $order->user?->email ?? '—' }}</p>
                <p class="text-gray-600">{{ $order->shipping_phone }}</p>
            </div>
        </div>

        <!-- Shipping Address -->
        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-2xs">
            <h3 class="text-base font-bold text-gray-900 border-b border-gray-100 pb-3">Shipping Address</h3>
            <div class="mt-3 space-y-1 text-sm text-gray-600">
                <p class="font-semibold text-gray-900">{{ $order->shipping_name }}</p>
                <p>{{ $order->shipping_address }}</p>
                <p>{{ $order->shipping_city }}, {{ $order->shipping_state }} - {{ $order->shipping_pincode }}</p>
                <p>{{ $order->shipping_country }}</p>
                <p class="pt-1 text-xs text-gray-500">Phone: {{ $order->shipping_phone }}</p>
            </div>
        </div>

        <!-- Payment Information -->
        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-2xs">
            <h3 class="text-base font-bold text-gray-900 border-b border-gray-100 pb-3">Payment Details</h3>
            @if ($order->payment)
                <div class="mt-3 space-y-2 text-sm">
                    <div class="flex justify-between">
                        <span class="text-gray-500">Method:</span>
                        <span class="font-semibold uppercase text-gray-900">{{ $order->payment->payment_method }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">Transaction ID:</span>
                        <span class="font-mono text-xs text-gray-800">{{ $order->payment->transaction_id ?? '—' }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">Status:</span>
                        <x-status-badge :status="$order->payment->status" />
                    </div>
                    @if ($order->payment->paid_at)
                        <div class="flex justify-between">
                            <span class="text-gray-500">Paid At:</span>
                            <span class="text-xs text-gray-700">{{ $order->payment->paid_at->format('d M Y, h:i A') }}</span>
                        </div>
                    @endif
                </div>
            @else
                <p class="mt-3 text-xs text-gray-400">No payment record attached.</p>
            @endif
        </div>
    </div>
</div>
@endsection

