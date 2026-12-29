@extends('admin.layouts.app')

@section('title', 'Products')

@section('content')
<!-- Top Filter & Action Bar -->
<div class="mb-6 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
    <form action="{{ route('admin.products.index') }}" method="GET" class="flex flex-wrap items-center gap-3">
        <input
            type="search"
            name="search"
            value="{{ request('search') }}"
            placeholder="Search name, SKU, brand..."
            class="w-60 rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-900 focus:border-admin focus:outline-none"
        >

        <select name="category_id" class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-700 focus:border-admin focus:outline-none">
            <option value="">All Categories</option>
            @foreach ($categories as $cat)
                <option value="{{ $cat->id }}" @selected((int) request('category_id') === (int) $cat->id)>
                    {{ $cat->name }}
                </option>
            @endforeach
        </select>

        <select name="stock" class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-700 focus:border-admin focus:outline-none">
            <option value="">All Stock Levels</option>
            <option value="in_stock" @selected(request('stock') === 'in_stock')>In Stock</option>
            <option value="low_stock" @selected(request('stock') === 'low_stock')>Low Stock</option>
            <option value="out_of_stock" @selected(request('stock') === 'out_of_stock')>Out of Stock</option>
        </select>

        <select name="status" class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-700 focus:border-admin focus:outline-none">
            <option value="">All Statuses</option>
            <option value="active" @selected(request('status') === 'active')>Active</option>
            <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
        </select>

        <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">
            Filter
        </button>

        @if (request()->hasAny(['search', 'category_id', 'stock', 'status']))
            <a href="{{ route('admin.products.index') }}" class="text-xs font-semibold text-gray-500 hover:text-gray-800">
                Reset
            </a>
        @endif
    </form>

    <a href="{{ route('admin.products.create') }}" class="inline-flex items-center justify-center gap-2 rounded-lg bg-admin px-4 py-2.5 text-sm font-semibold text-white shadow-xs hover:bg-blue-700">
        <span>+ Add Product</span>
    </a>
</div>

<!-- Products Data Table (Matching Products List Admin Mockup) -->
<div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-2xs">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 bg-gray-50 text-xs uppercase text-gray-500">
                <tr>
                    <th class="px-5 py-3.5 font-semibold">Image</th>
                    <th class="px-5 py-3.5 font-semibold">Product</th>
                    <th class="px-5 py-3.5 font-semibold">Category</th>
                    <th class="px-5 py-3.5 font-semibold">Price</th>
                    <th class="px-5 py-3.5 font-semibold">Stock</th>
                    <th class="px-5 py-3.5 font-semibold">Status</th>
                    <th class="px-5 py-3.5 font-semibold">Featured</th>
                    <th class="px-5 py-3.5 font-semibold text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($products as $product)
                    @php
                        $totalStock = $product->totalStock();
                        $stockStatus = $product->stockStatus();
                        $stockLabel = $product->stockStatusLabel();
                    @endphp
                    <tr class="hover:bg-gray-50/70">
                        <td class="px-5 py-3.5">
                            <img
                                src="{{ $product->primaryImageUrl() }}"
                                alt="{{ $product->name }}"
                                class="h-12 w-14 rounded-lg border border-gray-200 object-cover bg-gray-50"
                            >
                        </td>
                        <td class="px-5 py-3.5">
                            <div class="font-bold text-gray-900">{{ $product->name }}</div>
                            <div class="text-xs text-gray-400">SKU: {{ $product->sku }} &bull; {{ $product->brand ?? 'ShoeStore' }}</div>
                        </td>
                        <td class="px-5 py-3.5 text-gray-700">{{ $product->category?->name ?? '—' }}</td>
                        <td class="px-5 py-3.5">
                            <span class="font-bold text-gray-900">₹{{ number_format($product->effectivePrice(), 0) }}</span>
                            @if ($product->hasDiscount())
                                <span class="block text-xs text-gray-400 line-through">₹{{ number_format((float) $product->price, 0) }}</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5">
                            <div class="flex items-center gap-2">
                                <span class="font-semibold text-gray-900">{{ $totalStock }}</span>
                                <x-status-badge :status="$stockStatus" :label="$stockLabel" />
                            </div>
                        </td>
                        <td class="px-5 py-3.5">
                            <x-status-badge :status="$product->status" />
                        </td>
                        <td class="px-5 py-3.5">
                            @if ($product->featured)
                                <span class="inline-flex items-center rounded-md bg-blue-50 px-2 py-0.5 text-xs font-semibold text-admin">Featured</span>
                            @else
                                <span class="text-xs text-gray-400">Standard</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 text-right">
                            <div class="inline-flex items-center gap-1.5">
                                <a href="{{ route('admin.products.show', $product) }}" class="rounded-lg border border-gray-200 bg-white px-2.5 py-1 text-xs font-semibold text-gray-700 hover:bg-gray-50" title="View">
                                    View
                                </a>
                                <a href="{{ route('admin.products.edit', $product) }}" class="rounded-lg border border-blue-200 bg-blue-50 px-2.5 py-1 text-xs font-semibold text-admin hover:bg-blue-100" title="Edit">
                                    Edit
                                </a>
                                <form action="{{ route('admin.products.toggle-status', $product) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700 hover:bg-amber-100">
                                        {{ $product->status === 'active' ? 'Deactivate' : 'Activate' }}
                                    </button>
                                </form>
                                <form action="{{ route('admin.products.destroy', $product) }}" method="POST" data-confirm="Delete product '{{ $product->name }}'?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1 text-xs font-semibold text-red-600 hover:bg-red-100" title="Delete">
                                        Delete
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-5 py-10 text-center text-gray-400">No products match the selected filters.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($products->hasPages())
        <div class="border-t border-gray-100 px-5 py-3">
            {{ $products->links() }}
        </div>
    @endif
</div>
@endsection

