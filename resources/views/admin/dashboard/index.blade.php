@extends('admin.layouts.app')

@section('title', 'Dashboard')

@section('content')
@php
    $unreadOrderNotifications = auth()->user() ? auth()->user()->unreadNotifications()->latest()->limit(5)->get() : collect();
@endphp

@if($unreadOrderNotifications->isNotEmpty())
<div class="mb-6 rounded-xl border border-blue-200 bg-blue-50/70 p-4 shadow-2xs">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-2.5">
            <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-admin text-white">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                </svg>
            </span>
            <div>
                <h3 class="text-sm font-extrabold text-gray-900">New Customer Order Notifications ({{ auth()->user()->unreadNotifications()->count() }})</h3>
                <p class="text-xs text-gray-600">Recent orders placed by customers:</p>
            </div>
        </div>
        <a href="{{ route('admin.notifications.index') }}" class="text-xs font-bold text-admin hover:underline">View All Notifications →</a>
    </div>

    <div class="mt-3 divide-y divide-blue-100 rounded-lg border border-blue-100 bg-white">
        @foreach($unreadOrderNotifications as $notification)
            @php $nData = $notification->data; @endphp
            <div class="flex flex-col gap-2 px-4 py-2.5 sm:flex-row sm:items-center sm:justify-between">
                <div class="text-xs text-gray-800">
                    <span class="font-extrabold text-gray-900">{{ $nData['customer_name'] ?? 'Customer' }}</span>
                    ordered
                    <span class="font-bold text-admin">{{ $nData['items_summary'] ?? 'items' }}</span>
                    <span class="ml-1 rounded bg-slate-100 px-1.5 py-0.5 text-[11px] font-bold text-gray-700">#{{ $nData['order_number'] ?? '' }}</span>
                    <span class="ml-1 text-[11px] font-bold uppercase {{ ($nData['payment_method'] ?? '') === 'cod' ? 'text-amber-700' : 'text-emerald-700' }}">({{ strtoupper($nData['payment_method'] ?? 'ONLINE') }} • ₹{{ number_format((float) ($nData['total_amount'] ?? 0), 2) }})</span>
                </div>
                <form action="{{ route('admin.notifications.read', $notification->id) }}" method="POST">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-1 rounded-md bg-admin px-2.5 py-1 text-[11px] font-bold text-white hover:bg-blue-700">
                        <span>View Order</span>
                    </button>
                </form>
            </div>
        @endforeach
    </div>
</div>
@endif

<!-- KPI Summary Cards (Matching Admin Dashboard Mockup) -->
<div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
    <!-- Total Products -->
    <a href="{{ route('admin.products.index') }}" class="rounded-xl border border-gray-200 bg-white p-5 shadow-2xs hover:border-admin transition">
        <div class="flex items-center gap-4">
            <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-blue-50 text-admin">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                </svg>
            </div>
            <div>
                <p class="text-xs font-medium text-gray-500">Total Products</p>
                <p class="text-2xl font-extrabold text-gray-900">{{ number_format($stats['total_products'] ?? 0) }}</p>
            </div>
        </div>
    </a>

    <!-- Total Orders -->
    <a href="{{ route('admin.orders.index') }}" class="rounded-xl border border-gray-200 bg-white p-5 shadow-2xs hover:border-admin transition">
        <div class="flex items-center gap-4">
            <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17" />
                </svg>
            </div>
            <div>
                <p class="text-xs font-medium text-gray-500">Total Orders</p>
                <p class="text-2xl font-extrabold text-gray-900">{{ number_format($stats['total_orders'] ?? 0) }}</p>
            </div>
        </div>
    </a>

    <!-- Total Sales -->
    <a href="{{ route('admin.reports.index') }}" class="rounded-xl border border-gray-200 bg-white p-5 shadow-2xs hover:border-emerald-500 transition">
        <div class="flex items-center gap-4">
            <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div>
                <p class="text-xs font-medium text-gray-500">Total Sales</p>
                <p class="text-2xl font-extrabold text-emerald-600">₹{{ number_format((float) ($stats['total_sales'] ?? 0), 0) }}</p>
            </div>
        </div>
    </a>

    <!-- Total Customers -->
    <a href="{{ route('admin.customers.index') }}" class="rounded-xl border border-gray-200 bg-white p-5 shadow-2xs hover:border-admin transition">
        <div class="flex items-center gap-4">
            <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-sky-50 text-sky-600">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
            </div>
            <div>
                <p class="text-xs font-medium text-gray-500">Total Customers</p>
                <p class="text-2xl font-extrabold text-gray-900">{{ number_format($stats['total_customers'] ?? 0) }}</p>
            </div>
        </div>
    </a>

    <!-- Low Stock -->
    <a href="{{ route('admin.products.index', ['stock' => 'low_stock']) }}" class="rounded-xl border border-gray-200 bg-white p-5 shadow-2xs hover:border-amber-500 transition">
        <div class="flex items-center gap-4">
            <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
            </div>
            <div>
                <p class="text-xs font-medium text-gray-500">Low Stock</p>
                <p class="text-2xl font-extrabold text-amber-600">{{ number_format($stats['low_stock'] ?? 0) }}</p>
            </div>
        </div>
    </a>

    <!-- Out of Stock -->
    <a href="{{ route('admin.products.index', ['stock' => 'out_of_stock']) }}" class="rounded-xl border border-gray-200 bg-white p-5 shadow-2xs hover:border-red-500 transition">
        <div class="flex items-center gap-4">
            <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-red-50 text-red-600">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div>
                <p class="text-xs font-medium text-gray-500">Out of Stock</p>
                <p class="text-2xl font-extrabold text-red-600">{{ number_format($stats['out_of_stock'] ?? 0) }}</p>
            </div>
        </div>
    </a>

    <!-- Pending Orders -->
    <a href="{{ route('admin.orders.index', ['status' => 'processing']) }}" class="rounded-xl border border-gray-200 bg-white p-5 shadow-2xs hover:border-orange-500 transition">
        <div class="flex items-center gap-4">
            <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-orange-50 text-orange-600">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div>
                <p class="text-xs font-medium text-gray-500">Pending Orders</p>
                <p class="text-2xl font-extrabold text-gray-900">{{ number_format($stats['pending_orders'] ?? 0) }}</p>
            </div>
        </div>
    </a>

    <!-- Completed Orders -->
    <a href="{{ route('admin.orders.index', ['status' => 'delivered']) }}" class="rounded-xl border border-gray-200 bg-white p-5 shadow-2xs hover:border-teal-500 transition">
        <div class="flex items-center gap-4">
            <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-teal-50 text-teal-600">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div>
                <p class="text-xs font-medium text-gray-500">Completed Orders</p>
                <p class="text-2xl font-extrabold text-gray-900">{{ number_format($stats['completed_orders'] ?? 0) }}</p>
            </div>
        </div>
    </a>
</div>

<!-- Pure HTML/CSS/SVG Charts (Daily Sales & Monthly Revenue) -->
@php
    $dailyList = collect($dailySales ?? []);
    $maxDailyRevenue = max(1, (float) $dailyList->max('revenue'));

    $monthlyList = collect($monthlySales ?? []);
    $maxMonthlyRevenue = max(1, (float) $monthlyList->max('revenue'));
@endphp

<div class="mt-8 grid grid-cols-1 gap-6 lg:grid-cols-2">
    <!-- Daily Sales Bar Chart (Last 7 Days) -->
    <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-2xs">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-base font-bold text-gray-900">Daily Sales (Last 7 Days)</h2>
                <p class="text-xs text-gray-500">Paid revenue and order count per day</p>
            </div>
            <span class="rounded-lg bg-blue-50 px-2.5 py-1 text-xs font-semibold text-admin">7-Day Trend</span>
        </div>

        <div class="mt-6 flex h-48 items-end justify-between gap-3 border-b border-gray-100 pb-2">
            @foreach ($dailyList as $day)
                @php
                    $heightPercent = $day['revenue'] > 0 ? max(12, round(($day['revenue'] / $maxDailyRevenue) * 100)) : 6;
                @endphp
                <div class="flex flex-1 flex-col items-center gap-2">
                    <span class="text-[11px] font-semibold text-gray-600">
                        {{ $day['revenue'] > 0 ? '₹'.number_format($day['revenue'], 0) : '₹0' }}
                    </span>
                    <div class="flex h-32 w-full items-end justify-center rounded-t-lg bg-slate-50 px-1.5">
                        <div
                            class="w-full rounded-t-md {{ $day['revenue'] > 0 ? 'bg-admin' : 'bg-gray-200' }} transition-all"
                            style="height: {{ $heightPercent }}%"
                            title="{{ $day['label'] }}: ₹{{ number_format($day['revenue'], 0) }} ({{ $day['orders'] }} orders)"
                        ></div>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="mt-2 flex justify-between gap-3 text-center">
            @foreach ($dailyList as $day)
                <div class="flex-1">
                    <p class="text-xs font-semibold text-gray-700">{{ $day['label'] }}</p>
                    <p class="text-[10px] text-gray-400">{{ $day['orders'] }} ord</p>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Monthly Revenue Chart (Last 6 Months) -->
    <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-2xs">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-base font-bold text-gray-900">Monthly Revenue (Last 6 Months)</h2>
                <p class="text-xs text-gray-500">Monthly revenue &amp; order volume breakdown</p>
            </div>
            <span class="rounded-lg bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">6-Month View</span>
        </div>

        <div class="mt-6 space-y-3.5">
            @foreach ($monthlyList as $month)
                @php
                    $barWidth = $month['revenue'] > 0 ? max(8, round(($month['revenue'] / $maxMonthlyRevenue) * 100)) : 3;
                @endphp
                <div>
                    <div class="flex items-center justify-between text-xs mb-1">
                        <span class="font-semibold text-gray-700">{{ $month['label'] }}</span>
                        <span class="font-bold text-gray-900">
                            ₹{{ number_format($month['revenue'], 0) }}
                            <span class="font-normal text-gray-400">({{ $month['orders'] }} orders)</span>
                        </span>
                    </div>
                    <div class="h-2.5 w-full overflow-hidden rounded-full bg-gray-100">
                        <div class="h-full rounded-full bg-emerald-500" style="width: {{ $barWidth }}%"></div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>

<!-- Best-Selling Products & Recent Orders -->
<div class="mt-8 grid grid-cols-1 gap-6 lg:grid-cols-2">
    <!-- Top-Selling Products -->
    <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-2xs">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-base font-bold text-gray-900">Top-Selling Products</h2>
            <a href="{{ route('admin.reports.index') }}" class="text-xs font-semibold text-admin hover:underline">Full Report &rarr;</a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-gray-100 text-xs uppercase text-gray-400">
                        <th class="pb-2.5 font-semibold">Product</th>
                        <th class="pb-2.5 font-semibold text-center">Units Sold</th>
                        <th class="pb-2.5 font-semibold text-right">Revenue</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($topProducts ?? [] as $item)
                        <tr>
                            <td class="py-3 font-semibold text-gray-900">{{ $item->product_name }}</td>
                            <td class="py-3 text-center font-medium text-gray-700">{{ number_format((int) $item->units_sold) }}</td>
                            <td class="py-3 text-right font-bold text-gray-900">₹{{ number_format((float) $item->total_revenue, 0) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="py-6 text-center text-xs text-gray-400">No sales recorded yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Recent Orders -->
    <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-2xs">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-base font-bold text-gray-900">Recent Orders</h2>
            <a href="{{ route('admin.orders.index') }}" class="text-xs font-semibold text-admin hover:underline">View All &rarr;</a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-gray-100 text-xs uppercase text-gray-400">
                        <th class="pb-2.5 font-semibold">Order ID</th>
                        <th class="pb-2.5 font-semibold">Customer</th>
                        <th class="pb-2.5 font-semibold">Amount</th>
                        <th class="pb-2.5 font-semibold">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($recentOrders ?? [] as $order)
                        <tr>
                            <td class="py-3 font-bold text-admin">
                                <a href="{{ route('admin.orders.show', $order) }}" class="hover:underline">
                                    #{{ $order->order_number }}
                                </a>
                            </td>
                            <td class="py-3 text-gray-700">{{ $order->shipping_name }}</td>
                            <td class="py-3 font-semibold text-gray-900">₹{{ number_format((float) $order->total_amount, 0) }}</td>
                            <td class="py-3">
                                <x-status-badge :status="$order->order_status" />
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-6 text-center text-xs text-gray-400">No orders placed yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
