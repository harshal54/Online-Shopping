@extends('admin.layouts.app')

@section('title', 'Customer Profile')

@section('content')
<div class="mb-6">
    <a href="{{ route('admin.customers.index') }}" class="text-xs font-semibold text-admin hover:underline">&larr; Back to Customers</a>
    <div class="mt-1 flex items-center justify-between">
        <h2 class="text-xl font-extrabold text-gray-900">{{ $customer->name }}</h2>
        <x-status-badge :status="$customer->status" />
    </div>
</div>

<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <div class="space-y-6">
        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-2xs space-y-3 text-sm">
            <h3 class="text-base font-bold text-gray-900 border-b border-gray-100 pb-2.5">Account Overview</h3>
            <p><span class="text-gray-400">Email:</span> <span class="font-medium text-gray-900">{{ $customer->email }}</span></p>
            <p><span class="text-gray-400">Phone:</span> <span class="font-medium text-gray-900">{{ $customer->phone ?? '—' }}</span></p>
            <p><span class="text-gray-400">Registered:</span> <span class="font-medium text-gray-900">{{ $customer->created_at?->format('d M Y') }}</span></p>
            <p><span class="text-gray-400">Total Spent:</span> <span class="font-bold text-emerald-600">₹{{ number_format($totalSpent, 0) }}</span></p>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-2xs">
            <h3 class="text-base font-bold text-gray-900 border-b border-gray-100 pb-2.5">Saved Addresses</h3>
            <div class="mt-3 space-y-3 text-sm">
                @forelse ($customer->addresses as $addr)
                    <div class="rounded-lg border border-gray-100 bg-gray-50 p-3">
                        <p class="font-semibold text-gray-900">{{ $addr->full_name }} ({{ $addr->phone }})</p>
                        <p class="text-xs text-gray-600">{{ $addr->address }}, {{ $addr->city }}, {{ $addr->state }} - {{ $addr->pincode }}</p>
                    </div>
                @empty
                    <p class="text-xs text-gray-400">No saved addresses.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="lg:col-span-2 rounded-xl border border-gray-200 bg-white p-6 shadow-2xs">
        <h3 class="text-base font-bold text-gray-900 border-b border-gray-100 pb-3">Order History ({{ $customer->orders->count() }})</h3>
        <div class="mt-4 overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-gray-100 text-xs uppercase text-gray-400">
                    <tr>
                        <th class="pb-2.5">Order ID</th>
                        <th class="pb-2.5">Date</th>
                        <th class="pb-2.5">Items</th>
                        <th class="pb-2.5">Total</th>
                        <th class="pb-2.5">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($customer->orders as $order)
                        <tr>
                            <td class="py-3 font-bold text-admin">
                                <a href="{{ route('admin.orders.show', $order) }}" class="hover:underline">#{{ $order->order_number }}</a>
                            </td>
                            <td class="py-3 text-gray-600">{{ ($order->placed_at ?? $order->created_at)?->format('d M Y') }}</td>
                            <td class="py-3 text-gray-700">{{ $order->items_count }}</td>
                            <td class="py-3 font-bold text-gray-900">₹{{ number_format((float) $order->total_amount, 0) }}</td>
                            <td class="py-3">
                                <x-status-badge :status="$order->order_status" />
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-6 text-center text-xs text-gray-400">No orders placed yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

