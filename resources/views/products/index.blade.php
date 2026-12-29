@extends('layouts.app')

@section('meta_title', ($activeCategory?->name ?? 'All Shoes & Slippers').' — ShoeStore')
@section('meta_description', $activeCategory?->description ?? 'Browse men, women, and kids shoes, slippers, sandals, and running shoes by size, brand, and price.')

@section('content')
<div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
    <div class="grid grid-cols-1 gap-8 lg:grid-cols-12">
        <!-- Left Sidebar Filters (Matching Product Listing Page Mockup) -->
        <aside class="lg:col-span-3">
            <form id="catalog-filter-form" action="{{ route('products.index') }}" method="GET" class="space-y-6 rounded-2xl border border-gray-200 bg-white p-5 shadow-2xs">
                @if (request('search'))
                    <input type="hidden" name="search" value="{{ request('search') }}">
                @endif

                <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                    <h2 class="text-sm font-extrabold uppercase tracking-wider text-gray-900">Filters</h2>
                    <a href="{{ route('products.index') }}" class="text-xs font-semibold text-primary hover:underline">Clear All</a>
                </div>

                <!-- Categories Filter -->
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-gray-900">Categories</h3>
                    <ul class="mt-3 space-y-2 text-sm">
                        <li>
                            <a
                                href="{{ route('products.index', array_filter(['search' => request('search'), 'sort' => $sort])) }}"
                                class="flex items-center justify-between {{ ! $activeCategory ? 'font-bold text-primary' : 'text-gray-600 hover:text-gray-900' }}"
                            >
                                <span>All Categories</span>
                            </a>
                        </li>
                        @foreach ($categories as $cat)
                            <li>
                                <a
                                    href="{{ route('products.index', array_merge(request()->except('page'), ['category' => $cat->slug])) }}"
                                    class="flex items-center justify-between {{ $activeCategory?->id === $cat->id ? 'font-bold text-primary' : 'text-gray-600 hover:text-gray-900' }}"
                                >
                                    <span>{{ $cat->name }}</span>
                                    <span class="text-xs text-gray-400">({{ $cat->products_count }})</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                    @if ($activeCategory)
                        <input type="hidden" name="category" value="{{ $activeCategory->slug }}">
                    @endif
                </div>

                <!-- Price Range Filter -->
                <div class="border-t border-gray-100 pt-5">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-gray-900">Price Range</h3>
                    <div class="mt-3 space-y-3">
                        <input
                            type="range"
                            id="price-range-slider"
                            min="500"
                            max="7000"
                            step="100"
                            value="{{ request('max_price', 7000) }}"
                            class="w-full accent-[#ef233c]"
                        >
                        <div class="flex items-center justify-between text-xs font-semibold text-gray-600">
                            <span>₹0</span>
                            <span id="price-range-display">Up to ₹{{ number_format((float) request('max_price', 7000), 0) }}</span>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <input
                                type="number"
                                name="min_price"
                                min="0"
                                value="{{ request('min_price') }}"
                                placeholder="Min ₹"
                                class="w-full rounded-lg border border-gray-300 px-2.5 py-1.5 text-xs text-gray-900 focus:border-primary focus:outline-none"
                            >
                            <input
                                type="number"
                                id="max-price-input"
                                name="max_price"
                                min="0"
                                value="{{ request('max_price') }}"
                                placeholder="Max ₹"
                                class="w-full rounded-lg border border-gray-300 px-2.5 py-1.5 text-xs text-gray-900 focus:border-primary focus:outline-none"
                            >
                        </div>
                    </div>
                </div>

                <!-- Size Filter -->
                <div class="border-t border-gray-100 pt-5">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-gray-900">Size</h3>
                    <div class="mt-3 space-y-2">
                        @foreach ($sizes as $size)
                            <label class="flex items-center gap-2.5 text-sm text-gray-700 cursor-pointer">
                                <input
                                    type="checkbox"
                                    name="sizes[]"
                                    value="{{ $size->name }}"
                                    @checked(in_array((string) $size->name, $selectedSizes, true))
                                    class="h-4 w-4 rounded border-gray-300 text-primary focus:ring-primary"
                                >
                                <span>Size {{ $size->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <!-- Brand Filter -->
                <div class="border-t border-gray-100 pt-5">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-gray-900">Brand</h3>
                    <div class="mt-3 space-y-2">
                        @foreach ($brands as $brandRow)
                            <label class="flex items-center justify-between text-sm text-gray-700 cursor-pointer">
                                <span class="flex items-center gap-2.5">
                                    <input
                                        type="checkbox"
                                        name="brands[]"
                                        value="{{ $brandRow->brand }}"
                                        @checked(in_array($brandRow->brand, $selectedBrands, true))
                                        class="h-4 w-4 rounded border-gray-300 text-primary focus:ring-primary"
                                    >
                                    <span>{{ $brandRow->brand }}</span>
                                </span>
                                <span class="text-xs text-gray-400">({{ $brandRow->products_count }})</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <!-- Availability & Offers Filter -->
                <div class="border-t border-gray-100 pt-5 space-y-2">
                    <label class="flex items-center gap-2.5 text-sm text-gray-700 cursor-pointer">
                        <input
                            type="checkbox"
                            name="in_stock"
                            value="1"
                            @checked(request()->boolean('in_stock'))
                            class="h-4 w-4 rounded border-gray-300 text-primary focus:ring-primary"
                        >
                        <span>In Stock Only</span>
                    </label>
                    <label class="flex items-center gap-2.5 text-sm text-gray-700 cursor-pointer">
                        <input
                            type="checkbox"
                            name="offers"
                            value="1"
                            @checked(request()->boolean('offers'))
                            class="h-4 w-4 rounded border-gray-300 text-primary focus:ring-primary"
                        >
                        <span>On Sale / Discount</span>
                    </label>
                </div>

                <input type="hidden" name="sort" id="filter-sort-hidden" value="{{ $sort }}">

                <button type="submit" class="w-full rounded-lg bg-primary px-4 py-2.5 text-xs font-bold uppercase tracking-wider text-white hover:bg-red-700 transition">
                    Apply Filters
                </button>
            </form>
        </aside>

        <!-- Right Product Grid -->
        <div class="lg:col-span-9">
            <!-- Header Bar with Product Count & Sort Dropdown -->
            <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-xl font-extrabold text-gray-900 sm:text-2xl">
                        {{ $activeCategory?->name ?? (request('search') ? 'Search: "'.request('search').'"' : "All Shoes & Slippers") }}
                        <span class="text-sm font-normal text-gray-400">({{ $products->total() }} {{ Str::plural('product', $products->total()) }})</span>
                    </h1>
                </div>

                <div class="flex items-center gap-2">
                    <label for="sort-select" class="text-xs font-semibold text-gray-500">Sort by:</label>
                    <select
                        id="sort-select"
                        class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-800 focus:border-primary focus:outline-none"
                    >
                        <option value="popular" @selected($sort === 'popular')>Popularity</option>
                        <option value="newest" @selected($sort === 'newest')>Newest</option>
                        <option value="price_asc" @selected($sort === 'price_asc')>Price: Low to High</option>
                        <option value="price_desc" @selected($sort === 'price_desc')>Price: High to Low</option>
                    </select>
                </div>
            </div>

            <!-- Products Grid -->
            @if ($products->isNotEmpty())
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($products as $product)
                        <x-product-card :product="$product" :wishlistedIds="$wishlistedIds" />
                    @endforeach
                </div>

                @if ($products->hasPages())
                    <div class="mt-8">
                        {{ $products->links() }}
                    </div>
                @endif
            @else
                <div class="rounded-2xl border border-gray-200 bg-white p-12 text-center shadow-2xs">
                    <p class="text-base font-bold text-gray-900">No shoes or slippers match your selected filters.</p>
                    <p class="mt-1 text-sm text-gray-500">Try clearing some filters or searching for another keyword.</p>
                    <a href="{{ route('products.index') }}" class="mt-4 inline-flex items-center rounded-lg bg-primary px-5 py-2.5 text-xs font-bold text-white hover:bg-red-700">
                        Reset All Filters
                    </a>
                </div>
            @endif
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const sortSelect = document.getElementById('sort-select');
    const sortHidden = document.getElementById('filter-sort-hidden');
    const filterForm = document.getElementById('catalog-filter-form');

    if (sortSelect && sortHidden && filterForm) {
        sortSelect.addEventListener('change', function () {
            sortHidden.value = sortSelect.value;
            filterForm.submit();
        });
    }

    const slider = document.getElementById('price-range-slider');
    const maxInput = document.getElementById('max-price-input');
    const display = document.getElementById('price-range-display');

    if (slider && maxInput && display) {
        slider.addEventListener('input', function () {
            maxInput.value = slider.value;
            display.textContent = 'Up to ₹' + Number(slider.value).toLocaleString('en-IN');
        });
    }
});
</script>
@endpush
@endsection

