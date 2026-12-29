@extends('admin.layouts.app')

@section('title', 'Product Details')

@section('content')
<div class="mb-6 flex items-center justify-between">
    <div>
        <a href="{{ route('admin.products.index') }}" class="text-xs font-semibold text-admin hover:underline">&larr; Back to Products</a>
        <h2 class="mt-1 text-xl font-extrabold text-gray-900">{{ $product->name }}</h2>
    </div>
    <div class="flex items-center gap-2">
        <a href="{{ route('admin.products.edit', $product) }}" class="rounded-lg bg-admin px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
            Edit Product
        </a>
    </div>
</div>

<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-2xs space-y-4">
        <img src="{{ $product->primaryImageUrl() }}" alt="{{ $product->name }}" class="h-56 w-full rounded-xl object-cover border border-gray-100">
        <div class="grid grid-cols-4 gap-2">
            @foreach ($product->images as $img)
                <img src="{{ $img->imageUrl() }}" alt="Gallery" class="h-14 w-full rounded-lg object-cover border {{ $img->is_primary ? 'border-admin' : 'border-gray-200' }}">
            @endforeach
        </div>
    </div>

    <div class="lg:col-span-2 space-y-6">
        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-2xs">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-4">
                <div>
                    <p class="text-xs font-semibold uppercase text-gray-400">{{ $product->brand ?? 'ShoeStore' }} &bull; SKU: {{ $product->sku }}</p>
                    <h3 class="text-lg font-bold text-gray-900">{{ $product->name }}</h3>
                </div>
                <x-status-badge :status="$product->status" />
            </div>

            <div class="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-4 text-sm">
                <div>
                    <p class="text-xs text-gray-400">Category</p>
                    <p class="font-semibold text-gray-900">{{ $product->category?->name ?? '—' }}</p>
                </div>
                <div>
                    <p class="text-xs text-gray-400">Regular Price</p>
                    <p class="font-semibold text-gray-900">₹{{ number_format((float) $product->price, 0) }}</p>
                </div>
                <div>
                    <p class="text-xs text-gray-400">Sale Price</p>
                    <p class="font-bold text-emerald-600">
                        {{ $product->sale_price ? '₹'.number_format((float) $product->sale_price, 0) : '—' }}
                    </p>
                </div>
                <div>
                    <p class="text-xs text-gray-400">Color</p>
                    <p class="font-semibold text-gray-900">{{ $product->color ?? '—' }}</p>
                </div>
            </div>

            <div class="mt-4 border-t border-gray-100 pt-4 text-sm text-gray-600">
                {{ $product->description }}
            </div>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-2xs">
            <h3 class="text-base font-bold text-gray-900 mb-4">Per-Size Inventory Breakdown</h3>
            <table class="w-full text-left text-sm">
                <thead class="border-b border-gray-200 text-xs uppercase text-gray-400">
                    <tr>
                        <th class="pb-2.5">Size</th>
                        <th class="pb-2.5">SKU</th>
                        <th class="pb-2.5">Quantity</th>
                        <th class="pb-2.5">Price</th>
                        <th class="pb-2.5 text-right">Stock Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach ($product->variants as $variant)
                        <tr>
                            <td class="py-2.5 font-bold text-gray-900">{{ $variant->size?->name }}</td>
                            <td class="py-2.5 font-mono text-xs text-gray-500">{{ $variant->sku }}</td>
                            <td class="py-2.5 font-semibold text-gray-900">{{ $variant->availableQuantity() }}</td>
                            <td class="py-2.5 text-gray-700">₹{{ number_format((float) $variant->price, 0) }}</td>
                            <td class="py-2.5 text-right">
                                <x-status-badge :status="$variant->stockStatus()" :label="$variant->stockStatusLabel()" />
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

