@extends('admin.layouts.app')

@section('title', 'Add Product')

@section('content')
<form action="{{ route('admin.products.store') }}" method="POST" enctype="multipart/form-data">
    @csrf

    <!-- Top Header Action -->
    <div class="mb-6 flex items-center justify-between">
        <div>
            <a href="{{ route('admin.products.index') }}" class="text-xs font-semibold text-admin hover:underline">&larr; Back to Products</a>
            <h2 class="mt-1 text-xl font-extrabold text-gray-900">Add Product</h2>
        </div>
        <button type="submit" class="rounded-lg bg-admin px-5 py-2.5 text-sm font-semibold text-white shadow-xs hover:bg-blue-700">
            Save Product
        </button>
    </div>

    <!-- Two-Column Layout Matching Add Product Admin Mockup -->
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        <!-- Left Column: Basic Information, Pricing & Description -->
        <div class="lg:col-span-7 space-y-6">
            <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-2xs space-y-5">
                <h3 class="text-base font-bold text-gray-900 border-b border-gray-100 pb-3">Basic Information</h3>

                <div>
                    <label for="name" class="block text-xs font-semibold uppercase tracking-wide text-gray-700">Product Name *</label>
                    <input
                        id="name"
                        type="text"
                        name="name"
                        value="{{ old('name') }}"
                        required
                        placeholder="Nike Running Shoes"
                        class="mt-1.5 w-full rounded-lg border border-gray-300 px-3.5 py-2.5 text-sm text-gray-900 focus:border-admin focus:outline-none"
                    >
                    @error('name')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="category_id" class="block text-xs font-semibold uppercase tracking-wide text-gray-700">Category *</label>
                        <select id="category_id" name="category_id" required class="mt-1.5 w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-900 focus:border-admin focus:outline-none">
                            <option value="">Select Category</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}" @selected((int) old('category_id') === (int) $cat->id)>
                                    {{ $cat->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('category_id')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="brand" class="block text-xs font-semibold uppercase tracking-wide text-gray-700">Brand</label>
                        <input
                            id="brand"
                            type="text"
                            name="brand"
                            value="{{ old('brand') }}"
                            placeholder="Nike"
                            class="mt-1.5 w-full rounded-lg border border-gray-300 px-3.5 py-2.5 text-sm text-gray-900 focus:border-admin focus:outline-none"
                        >
                        @error('brand')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="sku" class="block text-xs font-semibold uppercase tracking-wide text-gray-700">SKU *</label>
                        <input
                            id="sku"
                            type="text"
                            name="sku"
                            value="{{ old('sku') }}"
                            required
                            placeholder="NIK-2001"
                            class="mt-1.5 w-full rounded-lg border border-gray-300 px-3.5 py-2.5 text-sm uppercase text-gray-900 focus:border-admin focus:outline-none"
                        >
                        @error('sku')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="color" class="block text-xs font-semibold uppercase tracking-wide text-gray-700">Color</label>
                        <input
                            id="color"
                            type="text"
                            name="color"
                            value="{{ old('color') }}"
                            placeholder="Grey/Orange"
                            class="mt-1.5 w-full rounded-lg border border-gray-300 px-3.5 py-2.5 text-sm text-gray-900 focus:border-admin focus:outline-none"
                        >
                        @error('color')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="price" class="block text-xs font-semibold uppercase tracking-wide text-gray-700">Regular Price (₹) *</label>
                        <input
                            id="price"
                            type="number"
                            step="0.01"
                            min="0"
                            name="price"
                            value="{{ old('price') }}"
                            required
                            placeholder="3999"
                            class="mt-1.5 w-full rounded-lg border border-gray-300 px-3.5 py-2.5 text-sm text-gray-900 focus:border-admin focus:outline-none"
                        >
                        @error('price')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="sale_price" class="block text-xs font-semibold uppercase tracking-wide text-gray-700">Sale Price (₹)</label>
                        <input
                            id="sale_price"
                            type="number"
                            step="0.01"
                            min="0"
                            name="sale_price"
                            value="{{ old('sale_price') }}"
                            placeholder="2999"
                            class="mt-1.5 w-full rounded-lg border border-gray-300 px-3.5 py-2.5 text-sm text-gray-900 focus:border-admin focus:outline-none"
                        >
                        @error('sale_price')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="status" class="block text-xs font-semibold uppercase tracking-wide text-gray-700">Status *</label>
                        <select id="status" name="status" class="mt-1.5 w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-900 focus:border-admin focus:outline-none">
                            <option value="active" @selected(old('status', 'active') === 'active')>Active</option>
                            <option value="inactive" @selected(old('status') === 'inactive')>Inactive</option>
                        </select>
                    </div>

                    <div class="flex items-end pb-2">
                        <label class="inline-flex items-center gap-2.5 text-sm font-semibold text-gray-700">
                            <input type="checkbox" name="featured" value="1" @checked(old('featured')) class="h-4 w-4 rounded border-gray-300 text-admin focus:ring-admin">
                            <span>Mark as Featured Product</span>
                        </label>
                    </div>
                </div>

                <div>
                    <label for="description" class="block text-xs font-semibold uppercase tracking-wide text-gray-700">Description</label>
                    <textarea
                        id="description"
                        name="description"
                        rows="4"
                        placeholder="Lightweight and comfortable running shoes with superior cushioning and support..."
                        class="mt-1.5 w-full rounded-lg border border-gray-300 px-3.5 py-2.5 text-sm text-gray-900 focus:border-admin focus:outline-none"
                    >{{ old('description') }}</textarea>
                    @error('description')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        <!-- Right Column: Product Images & Per-Size Inventory Table -->
        <div class="lg:col-span-5 space-y-6">
            <!-- Product Images Upload -->
            <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-2xs">
                <h3 class="text-base font-bold text-gray-900 border-b border-gray-100 pb-3">Product Images</h3>

                <div class="mt-4">
                    <label for="images-input" class="flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed border-gray-300 bg-gray-50 p-6 text-center hover:border-admin hover:bg-blue-50/40 transition">
                        <svg class="h-8 w-8 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                        </svg>
                        <span class="mt-2 text-xs font-bold text-gray-700">Upload Images</span>
                        <span class="mt-0.5 text-[11px] text-gray-400">JPG, PNG, WEBP up to 4MB each</span>
                        <input id="images-input" type="file" name="images[]" multiple accept="image/*" class="hidden">
                    </label>
                    @error('images.*')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror

                    <div id="image-preview-grid" class="mt-4 grid grid-cols-4 gap-2.5"></div>
                </div>
            </div>

            <!-- Available Sizes & Stock -->
            <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-2xs">
                <h3 class="text-base font-bold text-gray-900 border-b border-gray-100 pb-3">Available Sizes &amp; Stock</h3>

                <div class="mt-4 overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-gray-200 text-gray-500 uppercase">
                                <th class="pb-2.5 font-semibold">Size</th>
                                <th class="pb-2.5 font-semibold">SKU</th>
                                <th class="pb-2.5 font-semibold">Quantity</th>
                                <th class="pb-2.5 font-semibold">Price (₹)</th>
                                <th class="pb-2.5 font-semibold text-right">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($sizes as $idx => $size)
                                @php
                                    $oldQty = (int) old("variants.{$idx}.quantity", 0);
                                @endphp
                                <tr data-variant-row>
                                    <td class="py-2.5 font-bold text-gray-900">
                                        <input type="hidden" name="variants[{{ $idx }}][size_id]" value="{{ $size->id }}">
                                        {{ $size->name }}
                                    </td>
                                    <td class="py-2.5 pr-2">
                                        <input
                                            type="text"
                                            name="variants[{{ $idx }}][sku]"
                                            value="{{ old("variants.{$idx}.sku") }}"
                                            placeholder="Auto SKU"
                                            class="w-24 rounded border border-gray-300 px-2 py-1 text-xs text-gray-800 focus:border-admin focus:outline-none"
                                        >
                                    </td>
                                    <td class="py-2.5 pr-2">
                                        <input
                                            type="number"
                                            min="0"
                                            name="variants[{{ $idx }}][quantity]"
                                            value="{{ $oldQty }}"
                                            data-qty-input
                                            class="w-16 rounded border border-gray-300 px-2 py-1 text-xs font-semibold text-gray-900 focus:border-admin focus:outline-none"
                                        >
                                    </td>
                                    <td class="py-2.5 pr-2">
                                        <input
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            name="variants[{{ $idx }}][price]"
                                            value="{{ old("variants.{$idx}.price") }}"
                                            placeholder="Default"
                                            class="w-20 rounded border border-gray-300 px-2 py-1 text-xs text-gray-800 focus:border-admin focus:outline-none"
                                        >
                                    </td>
                                    <td class="py-2.5 text-right">
                                        <span data-stock-badge class="inline-flex items-center rounded-md border px-2 py-0.5 text-[11px] font-semibold bg-red-100 text-red-700 border-red-200">
                                            Out of Stock
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</form>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const threshold = {{ (int) config('services.shoestore.low_stock_threshold', 3) }};

    function refreshBadge(row) {
        const input = row.querySelector('[data-qty-input]');
        const badge = row.querySelector('[data-stock-badge]');
        if (!input || !badge) {
            return;
        }
        const qty = parseInt(input.value || '0', 10);
        if (qty <= 0) {
            badge.textContent = 'Out of Stock';
            badge.className = 'inline-flex items-center rounded-md border px-2 py-0.5 text-[11px] font-semibold bg-red-100 text-red-700 border-red-200';
        } else if (qty <= threshold) {
            badge.textContent = 'Low Stock';
            badge.className = 'inline-flex items-center rounded-md border px-2 py-0.5 text-[11px] font-semibold bg-amber-100 text-amber-700 border-amber-200';
        } else {
            badge.textContent = 'In Stock';
            badge.className = 'inline-flex items-center rounded-md border px-2 py-0.5 text-[11px] font-semibold bg-emerald-100 text-emerald-700 border-emerald-200';
        }
    }

    document.querySelectorAll('[data-variant-row]').forEach(function (row) {
        refreshBadge(row);
        const input = row.querySelector('[data-qty-input]');
        if (input) {
            input.addEventListener('input', function () {
                refreshBadge(row);
            });
        }
    });

    const imageInput = document.getElementById('images-input');
    const previewGrid = document.getElementById('image-preview-grid');
    if (imageInput && previewGrid) {
        imageInput.addEventListener('change', function () {
            previewGrid.innerHTML = '';
            Array.from(imageInput.files || []).forEach(function (file) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    const img = document.createElement('img');
                    img.src = e.target.result;
                    img.className = 'h-16 w-full rounded-lg border border-gray-200 object-cover';
                    previewGrid.appendChild(img);
                };
                reader.readAsDataURL(file);
            });
        });
    }
});
</script>
@endpush
@endsection

