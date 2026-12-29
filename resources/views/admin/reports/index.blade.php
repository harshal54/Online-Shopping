@extends('admin.layouts.app')

@section('title', 'Sales & Analytics Reports')

@section('content')
<!-- Date Range Filters -->
@php
    $periods = [
        'today' => 'Today',
        'yesterday' => 'Yesterday',
        'this_week' => 'This Week',
        'this_month' => 'This Month',
        'this_year' => 'This Year',
        'custom' => 'Custom Range',
    ];
@endphp

<div class="mb-6 flex flex-col gap-4 rounded-xl border border-gray-200 bg-white p-4 shadow-2xs lg:flex-row lg:items-center lg:justify-between">
    <div class="flex flex-wrap items-center gap-2">
        @foreach ($periods as $key => $label)
            @if ($key !== 'custom')
                <a
                    href="{{ route('admin.reports.index', ['period' => $key]) }}"
                    class="rounded-lg px-3.5 py-1.5 text-xs font-bold transition {{ $period === $key ? 'bg-admin text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}"
                >
                    {{ $label }}
                </a>
            @endif
        @endforeach
    </div>

    <form action="{{ route('admin.reports.index') }}" method="GET" class="flex flex-wrap items-center gap-2">
        <input type="hidden" name="period" value="custom">
        <input
            type="date"
            name="start_date"
            value="{{ request('start_date', $startDate->toDateString()) }}"
            class="rounded-lg border border-gray-300 px-3 py-1.5 text-xs text-gray-800 focus:border-admin focus:outline-none"
        >
        <span class="text-xs text-gray-400">to</span>
        <input
            type="date"
            name="end_date"
            value="{{ request('end_date', $endDate->toDateString()) }}"
            class="rounded-lg border border-gray-300 px-3 py-1.5 text-xs text-gray-800 focus:border-admin focus:outline-none"
        >
        <button type="submit" class="rounded-lg bg-slate-800 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-slate-700">
            Apply Custom Range
        </button>
    </form>
</div>

<!-- KPI Summary Cards -->
<div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
    <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-2xs">
        <p class="text-xs font-medium text-gray-500">Total Revenue (Paid)</p>
        <p class="mt-1 text-2xl font-extrabold text-emerald-600">₹{{ number_format($metrics['total_revenue'], 0) }}</p>
    </div>
    <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-2xs">
        <p class="text-xs font-medium text-gray-500">Total Orders</p>
        <p class="mt-1 text-2xl font-extrabold text-gray-900">{{ number_format($metrics['total_orders']) }}</p>
    </div>
    <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-2xs">
        <p class="text-xs font-medium text-gray-500">Average Order Value</p>
        <p class="mt-1 text-2xl font-extrabold text-admin">₹{{ number_format($metrics['average_order_value'], 0) }}</p>
    </div>
    <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-2xs">
        <p class="text-xs font-medium text-gray-500">New Customers</p>
        <p class="mt-1 text-2xl font-extrabold text-gray-900">{{ number_format($metrics['total_customers']) }}</p>
    </div>
</div>

<!-- Top Products & Top Categories -->
<div class="mt-8 grid grid-cols-1 gap-6 lg:grid-cols-2">
    <!-- Top Products -->
    <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-2xs">
        <h3 class="text-base font-bold text-gray-900 mb-4">Top Products</h3>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-gray-100 text-xs uppercase text-gray-400">
                    <tr>
                        <th class="pb-2.5">Product</th>
                        <th class="pb-2.5 text-center">Units Sold</th>
                        <th class="pb-2.5 text-right">Revenue</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($topProducts as $prod)
                        <tr>
                            <td class="py-3">
                                <p class="font-semibold text-gray-900">{{ $prod->product_name }}</p>
                                <p class="text-xs text-gray-400">SKU: {{ $prod->sku }}</p>
                            </td>
                            <td class="py-3 text-center font-medium text-gray-700">{{ number_format((int) $prod->units_sold) }}</td>
                            <td class="py-3 text-right font-bold text-gray-900">₹{{ number_format((float) $prod->revenue, 0) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="py-6 text-center text-xs text-gray-400">No product sales in this period.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Top Categories -->
    <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-2xs">
        <h3 class="text-base font-bold text-gray-900 mb-4">Top Categories</h3>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-gray-100 text-xs uppercase text-gray-400">
                    <tr>
                        <th class="pb-2.5">Category</th>
                        <th class="pb-2.5 text-center">Units Sold</th>
                        <th class="pb-2.5 text-right">Revenue</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($topCategories as $cat)
                        <tr>
                            <td class="py-3 font-semibold text-gray-900">{{ $cat->name }}</td>
                            <td class="py-3 text-center font-medium text-gray-700">{{ number_format((int) $cat->units_sold) }}</td>
                            <td class="py-3 text-right font-bold text-gray-900">₹{{ number_format((float) $cat->revenue, 0) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="py-6 text-center text-xs text-gray-400">No category sales in this period.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Sales by Date & Sales by Month -->
<div class="mt-8 grid grid-cols-1 gap-6 lg:grid-cols-2">
    <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-2xs">
        <h3 class="text-base font-bold text-gray-900 mb-4">Sales by Date</h3>
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-100 text-xs uppercase text-gray-400">
                <tr>
                    <th class="pb-2.5">Date</th>
                    <th class="pb-2.5 text-center">Orders</th>
                    <th class="pb-2.5 text-right">Paid Revenue</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($salesByDate as $row)
                    <tr>
                        <td class="py-2.5 font-medium text-gray-800">{{ \Illuminate\Support\Carbon::parse($row->sale_date)->format('d M Y') }}</td>
                        <td class="py-2.5 text-center text-gray-600">{{ $row->orders_count }}</td>
                        <td class="py-2.5 text-right font-bold text-gray-900">₹{{ number_format((float) $row->revenue, 0) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="py-6 text-center text-xs text-gray-400">No daily records in this period.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-2xs">
        <h3 class="text-base font-bold text-gray-900 mb-4">Sales by Month (Last 6 Months)</h3>
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-100 text-xs uppercase text-gray-400">
                <tr>
                    <th class="pb-2.5">Month</th>
                    <th class="pb-2.5 text-center">Orders</th>
                    <th class="pb-2.5 text-right">Paid Revenue</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($salesByMonth as $mRow)
                    <tr>
                        <td class="py-2.5 font-medium text-gray-800">{{ $mRow['month'] }}</td>
                        <td class="py-2.5 text-center text-gray-600">{{ $mRow['orders_count'] }}</td>
                        <td class="py-2.5 text-right font-bold text-gray-900">₹{{ number_format((float) $mRow['revenue'], 0) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection

