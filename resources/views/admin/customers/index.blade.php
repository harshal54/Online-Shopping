@extends('admin.layouts.app')

@section('title', 'Customers')

@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-4">
    <form action="{{ route('admin.customers.index') }}" method="GET" class="flex flex-wrap items-center gap-3">
        <input
            type="search"
            name="search"
            value="{{ request('search') }}"
            placeholder="Search name, email, phone..."
            class="w-64 rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-900 focus:border-admin focus:outline-none"
        >

        <select name="status" class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-700 focus:border-admin focus:outline-none">
            <option value="">All Statuses</option>
            <option value="active" @selected(request('status') === 'active')>Active</option>
            <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
        </select>

        <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">
            Filter
        </button>
    </form>
</div>

<div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-2xs">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 bg-gray-50 text-xs uppercase text-gray-500">
                <tr>
                    <th class="px-5 py-3.5 font-semibold">Name</th>
                    <th class="px-5 py-3.5 font-semibold">Email</th>
                    <th class="px-5 py-3.5 font-semibold">Phone</th>
                    <th class="px-5 py-3.5 font-semibold">Orders</th>
                    <th class="px-5 py-3.5 font-semibold">Total Spent</th>
                    <th class="px-5 py-3.5 font-semibold">Status</th>
                    <th class="px-5 py-3.5 font-semibold">Registered Date</th>
                    <th class="px-5 py-3.5 font-semibold text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($customers as $customer)
                    <tr class="hover:bg-gray-50/70">
                        <td class="px-5 py-3.5 font-bold text-gray-900">{{ $customer->name }}</td>
                        <td class="px-5 py-3.5 text-gray-600">{{ $customer->email }}</td>
                        <td class="px-5 py-3.5 text-gray-600">{{ $customer->phone ?? '—' }}</td>
                        <td class="px-5 py-3.5 font-semibold text-gray-900">{{ $customer->orders_count }}</td>
                        <td class="px-5 py-3.5 font-bold text-emerald-600">₹{{ number_format((float) ($customer->total_spent ?? 0), 0) }}</td>
                        <td class="px-5 py-3.5">
                            <x-status-badge :status="$customer->status" />
                        </td>
                        <td class="px-5 py-3.5 text-gray-500 text-xs">{{ $customer->created_at?->format('d M Y') }}</td>
                        <td class="px-5 py-3.5 text-right">
                            <div class="inline-flex items-center gap-1.5">
                                <a href="{{ route('admin.customers.show', $customer) }}" class="rounded-lg border border-gray-200 bg-white px-2.5 py-1 text-xs font-semibold text-gray-700 hover:bg-gray-50">
                                    View
                                </a>
                                <form action="{{ route('admin.customers.toggle-status', $customer) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700 hover:bg-amber-100">
                                        {{ $customer->status === 'active' ? 'Deactivate' : 'Activate' }}
                                    </button>
                                </form>
                                <form action="{{ route('admin.customers.destroy', $customer) }}" method="POST" data-confirm="Archive customer '{{ $customer->name }}'?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1 text-xs font-semibold text-red-600 hover:bg-red-100">
                                        Delete
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-5 py-10 text-center text-gray-400">No customers found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($customers->hasPages())
        <div class="border-t border-gray-100 px-5 py-3">
            {{ $customers->links() }}
        </div>
    @endif
</div>
@endsection

