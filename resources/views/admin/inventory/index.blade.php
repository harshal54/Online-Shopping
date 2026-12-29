@extends('admin.layouts.app')

@section('title', 'Inventory Management')

@section('content')
<!-- Summary Strip -->
<div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
    <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-2xs">
        <p class="text-xs font-medium text-gray-500">Total Size Variants</p>
        <p class="mt-1 text-2xl font-extrabold text-gray-900">{{ number_format($summary['total_variants'] ?? 0) }}</p>
    </div>
    <div class="rounded-xl border border-amber-200 bg-amber-50/50 p-4 shadow-2xs">
        <p class="text-xs font-medium text-amber-700">Low Stock Variants (&le; {{ config('services.shoestore.low_stock_threshold', 3) }})</p>
        <p class="mt-1 text-2xl font-extrabold text-amber-600">{{ number_format($summary['low_stock_variants'] ?? 0) }}</p>
    </div>
    <div class="rounded-xl border border-red-200 bg-red-50/50 p-4 shadow-2xs">
        <p class="text-xs font-medium text-red-700">Out of Stock Variants (0)</p>
        <p class="mt-1 text-2xl font-extrabold text-red-600">{{ number_format($summary['out_of_stock_variants'] ?? 0) }}</p>
    </div>
</div>

<!-- Filters -->
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <form action="{{ route('admin.inventory.index') }}" method="GET" class="flex flex-wrap items-center gap-3">
        <input
            type="search"
            name="search"
            value="{{ request('search') }}"
            placeholder="Search product or variant SKU..."
            class="w-64 rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-900 focus:border-admin focus:outline-none"
        >

        <select name="size_id" class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-700 focus:border-admin focus:outline-none">
            <option value="">All Sizes</option>
            @foreach ($sizes as $size)
                <option value="{{ $size->id }}" @selected((int) request('size_id') === (int) $size->id)>
                    Size {{ $size->name }}
                </option>
            @endforeach
        </select>

        <select name="stock" class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-700 focus:border-admin focus:outline-none">
            <option value="">All Stock States</option>
            <option value="in_stock" @selected(request('stock') === 'in_stock')>In Stock</option>
            <option value="low_stock" @selected(request('stock') === 'low_stock')>Low Stock</option>
            <option value="out_of_stock" @selected(request('stock') === 'out_of_stock')>Out of Stock</option>
        </select>

        <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">
            Filter
        </button>

        @if (request()->hasAny(['search', 'size_id', 'stock']))
            <a href="{{ route('admin.inventory.index') }}" class="text-xs font-semibold text-gray-500 hover:text-gray-800">Reset</a>
        @endif
    </form>
</div>

<!-- Per-Size Inventory Table -->
<div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-2xs">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 bg-gray-50 text-xs uppercase text-gray-500">
                <tr>
                    <th class="px-5 py-3.5 font-semibold">Product</th>
                    <th class="px-5 py-3.5 font-semibold">Size</th>
                    <th class="px-5 py-3.5 font-semibold">Variant SKU</th>
                    <th class="px-5 py-3.5 font-semibold">Stock Status</th>
                    <th class="px-5 py-3.5 font-semibold">Update Quantity &amp; Price</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($variants as $variant)
                    <tr class="hover:bg-gray-50/70">
                        <td class="px-5 py-3.5">
                            <div class="flex items-center gap-3">
                                <img src="{{ $variant->product?->primaryImageUrl() }}" alt="{{ $variant->product?->name }}" class="h-10 w-12 rounded-lg border border-gray-200 object-cover">
                                <div>
                                    <a href="{{ route('admin.products.edit', $variant->product_id) }}" class="font-bold text-gray-900 hover:text-admin">
                                        {{ $variant->product?->name }}
                                    </a>
                                    <p class="text-xs text-gray-400">{{ $variant->product?->category?->name }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-5 py-3.5">
                            <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 bg-gray-50 font-bold text-gray-900">
                                {{ $variant->size?->name }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 font-mono text-xs text-gray-600">{{ $variant->sku }}</td>
                        <td class="px-5 py-3.5">
                            <x-status-badge :status="$variant->stockStatus()" :label="$variant->stockStatusLabel().' ('.$variant->availableQuantity().')'" />
                        </td>
                        <td class="px-5 py-3.5">
                            <form action="{{ route('admin.inventory.update', $variant) }}" method="POST" class="flex items-center gap-2">
                                @csrf
                                @method('PATCH')
                                <div>
                                    <label class="sr-only">Quantity</label>
                                    <input
                                        type="number"
                                        min="0"
                                        name="quantity"
                                        value="{{ $variant->quantity }}"
                                        class="w-20 rounded-lg border border-gray-300 px-2.5 py-1.5 text-xs font-semibold text-gray-900 focus:border-admin focus:outline-none"
                                    >
                                </div>
                                <div>
                                    <label class="sr-only">Price</label>
                                    <input
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        name="price"
                                        value="{{ $variant->price }}"
                                        class="w-24 rounded-lg border border-gray-300 px-2.5 py-1.5 text-xs text-gray-800 focus:border-admin focus:outline-none"
                                    >
                                </div>
                                <button type="submit" class="rounded-lg bg-admin px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-700">
                                    Save
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-5 py-10 text-center text-gray-400">No inventory records match your filter.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($variants->hasPages())
        <div class="border-t border-gray-100 px-5 py-3">
            {{ $variants->links() }}
        </div>
    @endif
</div>
@endsection

