@extends('layouts.app')

@section('meta_title', 'My Account | ShoeStore')

@section('content')
<div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
    <!-- Breadcrumbs -->
    <nav class="mb-6 flex items-center gap-2 text-xs font-medium text-gray-500">
        <a href="{{ route('home') }}" class="hover:text-primary">Home</a>
        <span>/</span>
        <span class="font-semibold text-gray-900">My Account</span>
    </nav>

    <div class="flex flex-col gap-8 lg:flex-row">
        <x-account-sidebar />

        <div class="min-w-0 flex-1 space-y-6">
            <!-- Welcome Banner -->
            <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-2xs">
                <h1 class="text-2xl font-extrabold text-gray-900">Hello, {{ $user->name }}!</h1>
                <p class="mt-1 text-sm text-gray-500">
                    From your account dashboard you can view your recent orders, manage your shipping addresses, and edit your profile and password.
                </p>

                <!-- Quick Summary Cards -->
                <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <a href="{{ route('orders.index') }}" class="rounded-xl border border-gray-200 bg-gray-50/50 p-4 hover:border-primary transition">
                        <span class="text-xs font-bold uppercase tracking-wider text-gray-400">Total Orders</span>
                        <p class="mt-1 text-2xl font-extrabold text-gray-900">{{ $ordersCount }}</p>
                        <span class="mt-2 inline-block text-xs font-semibold text-primary">View Order History &rarr;</span>
                    </a>

                    <a href="{{ route('account.wishlist') }}" class="rounded-xl border border-gray-200 bg-gray-50/50 p-4 hover:border-primary transition">
                        <span class="text-xs font-bold uppercase tracking-wider text-gray-400">Saved in Wishlist</span>
                        <p class="mt-1 text-2xl font-extrabold text-gray-900">{{ $wishlistCount }}</p>
                        <span class="mt-2 inline-block text-xs font-semibold text-primary">View Wishlist &rarr;</span>
                    </a>

                    <a href="{{ route('account.addresses') }}" class="rounded-xl border border-gray-200 bg-gray-50/50 p-4 hover:border-primary transition">
                        <span class="text-xs font-bold uppercase tracking-wider text-gray-400">Saved Addresses</span>
                        <p class="mt-1 text-2xl font-extrabold text-gray-900">{{ $addressesCount }}</p>
                        <span class="mt-2 inline-block text-xs font-semibold text-primary">Manage Addresses &rarr;</span>
                    </a>
                </div>
            </div>

            <!-- Profile & Default Address Row -->
            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <!-- Account Details Card -->
                <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-2xs">
                    <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                        <h2 class="text-base font-extrabold text-gray-900">Profile Details</h2>
                        <a href="{{ route('account.profile') }}" class="text-xs font-bold text-primary hover:underline">Edit</a>
                    </div>
                    <div class="mt-4 space-y-2 text-sm">
                        <p><span class="font-semibold text-gray-500">Name:</span> <span class="font-bold text-gray-900">{{ $user->name }}</span></p>
                        <p><span class="font-semibold text-gray-500">Email:</span> <span class="text-gray-800">{{ $user->email }}</span></p>
                        <p><span class="font-semibold text-gray-500">Phone:</span> <span class="text-gray-800">{{ $user->phone ?: 'Not added yet' }}</span></p>
                    </div>
                </div>

                <!-- Default Shipping Address Card -->
                <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-2xs">
                    <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                        <h2 class="text-base font-extrabold text-gray-900">Default Shipping Address</h2>
                        <a href="{{ route('account.addresses') }}" class="text-xs font-bold text-primary hover:underline">Manage</a>
                    </div>
                    @if ($defaultAddress)
                        <div class="mt-4 text-sm text-gray-600">
                            <p class="font-bold text-gray-900">{{ $defaultAddress->full_name }}</p>
                            <p class="text-xs text-gray-500">{{ $defaultAddress->phone }}</p>
                            <p class="mt-1.5 text-xs leading-relaxed">
                                {{ $defaultAddress->address }}, {{ $defaultAddress->city }}, {{ $defaultAddress->state }} - {{ $defaultAddress->pincode }}
                            </p>
                        </div>
                    @else
                        <div class="mt-4 text-xs text-gray-500">
                            <p>You have not saved a default delivery address yet.</p>
                            <a href="{{ route('account.addresses') }}" class="mt-2 inline-block font-bold text-primary hover:underline">
                                + Add Delivery Address
                            </a>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Recent Orders Table -->
            <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-2xs">
                <div class="flex items-center justify-between border-b border-gray-100 pb-4">
                    <h2 class="text-base font-extrabold text-gray-900">Recent Orders</h2>
                    <a href="{{ route('orders.index') }}" class="text-xs font-bold text-primary hover:underline">View All Orders &rarr;</a>
                </div>

                @if ($recentOrders->isEmpty())
                    <p class="py-8 text-center text-sm text-gray-500">You have not placed any orders yet.</p>
                @else
                    <div class="mt-4 overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead>
                                <tr class="border-b border-gray-100 text-xs uppercase tracking-wider text-gray-400">
                                    <th class="pb-3 font-bold">Order #</th>
                                    <th class="pb-3 font-bold">Date</th>
                                    <th class="pb-3 font-bold">Total</th>
                                    <th class="pb-3 font-bold">Order Status</th>
                                    <th class="pb-3 font-bold">Payment</th>
                                    <th class="pb-3 text-right font-bold">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 text-xs">
                                @foreach ($recentOrders as $order)
                                    <tr>
                                        <td class="py-3.5 font-extrabold text-gray-900">#{{ $order->order_number }}</td>
                                        <td class="py-3.5 text-gray-600">{{ ($order->placed_at ?? $order->created_at)->format('d M Y') }}</td>
                                        <td class="py-3.5 font-bold text-gray-900">₹{{ number_format((float) $order->total_amount, 0) }}</td>
                                        <td class="py-3.5"><x-status-badge :status="$order->order_status" /></td>
                                        <td class="py-3.5"><x-status-badge :status="$order->payment_status" /></td>
                                        <td class="py-3.5 text-right">
                                            <a href="{{ route('orders.show', $order->order_number) }}" class="font-bold text-primary hover:underline">
                                                View Details
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

