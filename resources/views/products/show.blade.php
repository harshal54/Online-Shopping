@extends('layouts.app')

@section('meta_title', $product->name.' — Buy Online at ShoeStore')
@section('meta_description', Str::limit($product->description ?? 'Buy '.$product->name.' online at ShoeStore.', 155))
@section('canonical_url', route('products.show', $product->slug))
@section('og_type', 'product')
@section('og_image', $product->primaryImageUrl())

@section('content')
@php
    $isWishlisted = in_array($product->id, $wishlistedIds, true);
    $reviewCount = 24 + (($product->id * 17) % 120);
    $initialAvailable = $defaultVariant ? $defaultVariant->availableQuantity() : 0;
@endphp

<div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
    <!-- Breadcrumbs -->
    <nav class="mb-6 flex items-center gap-2 text-xs text-gray-500">
        <a href="{{ route('home') }}" class="hover:text-primary">Home</a>
        <span>&rsaquo;</span>
        @if ($product->category)
            <a href="{{ route('products.category', $product->category->slug) }}" class="hover:text-primary">
                {{ $product->category->name }}
            </a>
            <span>&rsaquo;</span>
        @endif
        <span class="font-semibold text-gray-800">{{ $product->name }}</span>
    </nav>

    <!-- Product Main Card (Matching Product Details Page Mockup) -->
    <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-2xs lg:p-8">
        <div class="grid grid-cols-1 gap-8 lg:grid-cols-12">
            <!-- Left Column: Interactive Product Image Gallery -->
            <div class="lg:col-span-6 space-y-4">
                <div class="h-80 sm:h-96 aspect-[4/3] w-full overflow-hidden rounded-2xl border border-gray-100 bg-gray-50">
                    <img
                        id="main-product-image"
                        src="{{ $product->primaryImageUrl() }}"
                        alt="{{ $product->name }}"
                        class="h-full w-full object-cover object-center transition duration-300"
                    >
                </div>

                @if ($product->images->isNotEmpty())
                    <div class="flex flex-wrap gap-3">
                        @foreach ($product->images as $idx => $img)
                            <button
                                type="button"
                                data-gallery-thumb="{{ $img->imageUrl() }}"
                                class="h-16 w-20 overflow-hidden rounded-xl border-2 transition {{ $idx === 0 ? 'border-primary' : 'border-gray-200 hover:border-gray-400' }}"
                            >
                                <img src="{{ $img->imageUrl() }}" alt="Thumbnail {{ $idx + 1 }}" class="h-full w-full object-cover">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Right Column: Product Info, Size Selector, Quantity & Add to Cart -->
            <div class="lg:col-span-6 flex flex-col justify-between">
                <div class="space-y-5">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-gray-400">
                            {{ $product->brand ?? 'ShoeStore' }} &bull; SKU: {{ $product->sku }}
                        </p>
                        <h1 class="mt-1 text-2xl font-extrabold text-gray-900 sm:text-3xl">{{ $product->name }}</h1>

                        <!-- Star Rating -->
                        <div class="mt-2 flex items-center gap-2">
                            <span class="text-sm text-amber-400">★★★★★</span>
                            <span class="text-xs font-medium text-gray-500">({{ $reviewCount }} reviews)</span>
                        </div>
                    </div>

                    <!-- Price & Discount -->
                    <div class="flex items-baseline gap-3">
                        <span id="product-display-price" class="text-3xl font-extrabold text-gray-900">
                            ₹{{ number_format($product->effectivePrice(), 0) }}
                        </span>
                        @if ($product->hasDiscount())
                            <span class="text-lg text-gray-400 line-through">
                                ₹{{ number_format((float) $product->price, 0) }}
                            </span>
                            <span class="rounded-md bg-red-100 px-2.5 py-1 text-xs font-extrabold text-primary">
                                {{ $product->discountPercentage() }}% OFF
                            </span>
                        @endif
                    </div>

                    <!-- Color -->
                    @if ($product->color)
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-gray-600">
                                Color: <span class="font-bold text-gray-900">{{ $product->color }}</span>
                            </p>
                        </div>
                    @endif

                    <!-- Add to Cart Form -->
                    <form action="{{ route('cart.add') }}" method="POST" id="add-to-cart-form" class="space-y-5 pt-1">
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $product->id }}">
                        <input type="hidden" name="variant_id" id="selected-variant-id" value="{{ $defaultVariant?->id }}">

                        <!-- Size Selector -->
                        <div>
                            <div class="flex items-center justify-between">
                                <label class="block text-xs font-bold uppercase tracking-wide text-gray-700">Size:</label>
                                <span class="text-xs text-gray-400">UK / India Size</span>
                            </div>

                            <div class="mt-2.5 flex flex-wrap gap-2.5" id="size-selector-group">
                                @forelse ($variants as $variant)
                                    @php
                                        $avail = $variant->availableQuantity();
                                        $isSelected = $defaultVariant && $defaultVariant->id === $variant->id;
                                    @endphp
                                    <button
                                        type="button"
                                        data-size-btn
                                        data-variant-id="{{ $variant->id }}"
                                        data-size-name="{{ $variant->size?->name }}"
                                        data-available="{{ $avail }}"
                                        data-price="{{ (float) $product->effectivePrice() }}"
                                        class="h-11 min-w-12 rounded-xl border px-3.5 text-sm font-bold transition {{ $isSelected ? 'border-gray-900 bg-gray-900 text-white shadow-xs' : ($avail > 0 ? 'border-gray-300 bg-white text-gray-900 hover:border-gray-900' : 'border-gray-200 bg-gray-100 text-gray-400 opacity-70') }}"
                                    >
                                        {{ $variant->size?->name }}
                                    </button>
                                @empty
                                    <p class="text-xs font-semibold text-red-600">No sizes currently configured for this product.</p>
                                @endforelse
                            </div>
                        </div>

                        <!-- Quantity Selector + Live Stock Indicator -->
                        <div>
                            <label for="quantity-input" class="block text-xs font-bold uppercase tracking-wide text-gray-700">Quantity:</label>
                            <div class="mt-2 flex flex-wrap items-center gap-4">
                                <div class="inline-flex items-center rounded-xl border border-gray-300 bg-white">
                                    <button
                                        type="button"
                                        id="qty-minus-btn"
                                        class="px-3.5 py-2 text-base font-bold text-gray-600 hover:bg-gray-100 rounded-l-xl"
                                    >
                                        &minus;
                                    </button>
                                    <input
                                        type="number"
                                        id="quantity-input"
                                        name="quantity"
                                        value="1"
                                        min="1"
                                        max="{{ max(1, $initialAvailable) }}"
                                        class="w-14 border-x border-gray-200 py-2 text-center text-sm font-bold text-gray-900 focus:outline-none"
                                    >
                                    <button
                                        type="button"
                                        id="qty-plus-btn"
                                        class="px-3.5 py-2 text-base font-bold text-gray-600 hover:bg-gray-100 rounded-r-xl"
                                    >
                                        +
                                    </button>
                                </div>

                                <!-- Live Stock Status Label -->
                                <span
                                    id="live-stock-status"
                                    class="text-xs font-bold {{ $initialAvailable > 0 ? 'text-emerald-600' : 'text-red-600' }}"
                                >
                                    @if ($initialAvailable > 0)
                                        In Stock ({{ $initialAvailable }} left)
                                    @else
                                        Out of Stock
                                    @endif
                                </span>
                            </div>
                        </div>

                        <!-- Add to Cart & Wishlist Buttons -->
                        <div class="flex items-center gap-3 pt-2">
                            <button
                                type="submit"
                                id="add-to-cart-submit"
                                @disabled($initialAvailable <= 0)
                                class="flex-1 rounded-xl bg-primary px-6 py-3.5 text-sm font-bold text-white shadow-sm hover:bg-red-700 disabled:cursor-not-allowed disabled:bg-gray-300 disabled:text-gray-500 transition"
                            >
                                {{ $initialAvailable > 0 ? 'Add to Cart' : 'Out of Stock' }}
                            </button>
                        </div>
                    </form>

                    <!-- Separate Wishlist Form -->
                    <form action="{{ route('wishlist.toggle', $product) }}" method="POST" data-wishlist-form class="inline-block">
                        @csrf
                        <button
                            type="submit"
                            data-wishlist-btn
                            class="inline-flex items-center gap-2 rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-xs font-bold {{ $isWishlisted ? 'text-primary border-red-200 bg-red-50' : 'text-gray-700 hover:bg-gray-50' }}"
                        >
                            <svg class="h-4 w-4" fill="{{ $isWishlisted ? 'currentColor' : 'none' }}" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                            </svg>
                            <span>{{ $isWishlisted ? 'Saved in Wishlist' : 'Add to Wishlist' }}</span>
                        </button>
                    </form>
                </div>

                <!-- Trust Highlights -->
                <div class="mt-6 grid grid-cols-3 gap-3 border-t border-gray-100 pt-5 text-xs">
                    <div>
                        <p class="font-bold text-gray-900">Free Delivery</p>
                        <p class="text-gray-500">On orders above ₹499</p>
                    </div>
                    <div>
                        <p class="font-bold text-gray-900">Easy Returns</p>
                        <p class="text-gray-500">7 days return</p>
                    </div>
                    <div>
                        <p class="font-bold text-gray-900">Secure Payment</p>
                        <p class="text-gray-500">100% secure</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Product Information Tabs (Description, Specifications, Size Guide, Reviews) -->
        <div class="mt-10 border-t border-gray-200 pt-6">
            <div class="flex flex-wrap gap-6 border-b border-gray-200 text-sm font-bold">
                <button type="button" data-tab-btn="description" class="border-b-2 border-primary pb-3 text-primary">Description</button>
                <button type="button" data-tab-btn="specifications" class="border-b-2 border-transparent pb-3 text-gray-500 hover:text-gray-800">Specifications</button>
                <button type="button" data-tab-btn="size-guide" class="border-b-2 border-transparent pb-3 text-gray-500 hover:text-gray-800">Size Guide</button>
                <button type="button" data-tab-btn="reviews" class="border-b-2 border-transparent pb-3 text-gray-500 hover:text-gray-800">Reviews ({{ $reviewCount }})</button>
            </div>

            <div class="mt-5 text-sm text-gray-600 leading-relaxed">
                <div data-tab-panel="description">
                    <p>{{ $product->description }}</p>
                </div>

                <div data-tab-panel="specifications" class="hidden">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 max-w-xl">
                        <div class="flex justify-between border-b border-gray-100 py-1.5">
                            <span class="text-gray-400">Brand</span>
                            <span class="font-semibold text-gray-900">{{ $product->brand ?? 'ShoeStore' }}</span>
                        </div>
                        <div class="flex justify-between border-b border-gray-100 py-1.5">
                            <span class="text-gray-400">SKU</span>
                            <span class="font-semibold text-gray-900">{{ $product->sku }}</span>
                        </div>
                        <div class="flex justify-between border-b border-gray-100 py-1.5">
                            <span class="text-gray-400">Color</span>
                            <span class="font-semibold text-gray-900">{{ $product->color ?? 'Standard' }}</span>
                        </div>
                        <div class="flex justify-between border-b border-gray-100 py-1.5">
                            <span class="text-gray-400">Category</span>
                            <span class="font-semibold text-gray-900">{{ $product->category?->name ?? 'Footwear' }}</span>
                        </div>
                    </div>
                </div>

                <div data-tab-panel="size-guide" class="hidden">
                    <p class="mb-3">Standard UK / India Footwear Sizing Chart:</p>
                    <div class="overflow-x-auto max-w-lg">
                        <table class="w-full text-left text-xs border border-gray-200">
                            <thead class="bg-gray-50 text-gray-700">
                                <tr>
                                    <th class="p-2 border-b">UK / India Size</th>
                                    <th class="p-2 border-b">EU Size</th>
                                    <th class="p-2 border-b">Foot Length (cm)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <tr><td class="p-2 font-bold">6</td><td class="p-2">40</td><td class="p-2">25.0 cm</td></tr>
                                <tr><td class="p-2 font-bold">7</td><td class="p-2">41</td><td class="p-2">25.8 cm</td></tr>
                                <tr><td class="p-2 font-bold">8</td><td class="p-2">42</td><td class="p-2">26.6 cm</td></tr>
                                <tr><td class="p-2 font-bold">9</td><td class="p-2">43</td><td class="p-2">27.5 cm</td></tr>
                                <tr><td class="p-2 font-bold">10</td><td class="p-2">44</td><td class="p-2">28.3 cm</td></tr>
                                <tr><td class="p-2 font-bold">11</td><td class="p-2">45</td><td class="p-2">29.1 cm</td></tr>
                                <tr><td class="p-2 font-bold">12</td><td class="p-2">46</td><td class="p-2">30.0 cm</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div data-tab-panel="reviews" class="hidden space-y-3">
                    <div class="rounded-xl bg-gray-50 p-4">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-gray-900">Arjun K.</span>
                            <span class="text-amber-400 text-xs">★★★★★</span>
                        </div>
                        <p class="mt-1 text-xs text-gray-600">Super comfortable fit and great cushioning for daily running and walking.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Related Products -->
    @if ($relatedProducts->isNotEmpty())
        <div class="mt-12">
            <h2 class="text-xl font-extrabold text-gray-900">You May Also Like</h2>
            <div class="mt-5 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($relatedProducts as $relProduct)
                    <x-product-card :product="$relProduct" :wishlistedIds="$wishlistedIds" />
                @endforeach
            </div>
        </div>
    @endif
</div>

@php
    $jsonLdSchema = [
        '@context' => 'https://schema.org/',
        '@type' => 'Product',
        'name' => $product->name,
        'sku' => $product->sku,
        'description' => $product->description,
        'image' => [$product->primaryImageUrl()],
        'brand' => [
            '@type' => 'Brand',
            'name' => $product->brand ?? 'ShoeStore',
        ],
        'offers' => [
            '@type' => 'Offer',
            'url' => route('products.show', $product->slug),
            'priceCurrency' => 'INR',
            'price' => number_format((float) $product->effectivePrice(), 2, '.', ''),
            'availability' => $variants->sum(fn ($v) => $v->availableQuantity()) > 0
                ? 'https://schema.org/InStock'
                : 'https://schema.org/OutOfStock',
        ],
    ];
@endphp
<script type="application/ld+json">{!! json_encode($jsonLdSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Image Gallery Switcher
    const mainImage = document.getElementById('main-product-image');
    const thumbs = document.querySelectorAll('[data-gallery-thumb]');
    thumbs.forEach(function (thumb) {
        thumb.addEventListener('click', function () {
            const url = thumb.getAttribute('data-gallery-thumb');
            if (mainImage && url) {
                mainImage.src = url;
            }
            thumbs.forEach(function (t) {
                t.classList.remove('border-primary');
                t.classList.add('border-gray-200');
            });
            thumb.classList.remove('border-gray-200');
            thumb.classList.add('border-primary');
        });
    });

    // 2. Size Selector & Per-Size Stock Validation
    const sizeButtons = document.querySelectorAll('[data-size-btn]');
    const variantInput = document.getElementById('selected-variant-id');
    const stockStatusEl = document.getElementById('live-stock-status');
    const submitBtn = document.getElementById('add-to-cart-submit');
    const qtyInput = document.getElementById('quantity-input');
    const minusBtn = document.getElementById('qty-minus-btn');
    const plusBtn = document.getElementById('qty-plus-btn');

    function selectSizeButton(btn) {
        const variantId = btn.getAttribute('data-variant-id');
        const available = parseInt(btn.getAttribute('data-available') || '0', 10);

        if (variantInput) {
            variantInput.value = variantId;
        }

        sizeButtons.forEach(function (b) {
            const bAvail = parseInt(b.getAttribute('data-available') || '0', 10);
            b.className = 'h-11 min-w-12 rounded-xl border px-3.5 text-sm font-bold transition ' +
                (bAvail > 0
                    ? 'border-gray-300 bg-white text-gray-900 hover:border-gray-900'
                    : 'border-gray-200 bg-gray-100 text-gray-400 opacity-70');
        });

        btn.className = 'h-11 min-w-12 rounded-xl border px-3.5 text-sm font-bold transition border-gray-900 bg-gray-900 text-white shadow-xs';

        if (available > 0) {
            if (stockStatusEl) {
                stockStatusEl.textContent = 'In Stock (' + available + ' left)';
                stockStatusEl.className = 'text-xs font-bold text-emerald-600';
            }
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Add to Cart';
            }
            if (qtyInput) {
                qtyInput.max = String(available);
                if (parseInt(qtyInput.value || '1', 10) > available) {
                    qtyInput.value = String(available);
                }
            }
        } else {
            if (stockStatusEl) {
                stockStatusEl.textContent = 'Out of Stock';
                stockStatusEl.className = 'text-xs font-bold text-red-600';
            }
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Out of Stock';
            }
            if (qtyInput) {
                qtyInput.value = '1';
                qtyInput.max = '1';
            }
        }
    }

    sizeButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            selectSizeButton(btn);
        });
    });

    // 3. Quantity Stepper Controls
    if (minusBtn && qtyInput) {
        minusBtn.addEventListener('click', function () {
            const current = parseInt(qtyInput.value || '1', 10);
            if (current > 1) {
                qtyInput.value = String(current - 1);
            }
        });
    }

    if (plusBtn && qtyInput) {
        plusBtn.addEventListener('click', function () {
            const current = parseInt(qtyInput.value || '1', 10);
            const max = parseInt(qtyInput.max || '10', 10);
            if (current < max) {
                qtyInput.value = String(current + 1);
            }
        });
    }

    // 4. Product Details Tabs
    const tabBtns = document.querySelectorAll('[data-tab-btn]');
    const tabPanels = document.querySelectorAll('[data-tab-panel]');
    tabBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            const target = btn.getAttribute('data-tab-btn');
            tabBtns.forEach(function (b) {
                b.className = 'border-b-2 border-transparent pb-3 text-gray-500 hover:text-gray-800';
            });
            btn.className = 'border-b-2 border-primary pb-3 text-primary';

            tabPanels.forEach(function (panel) {
                if (panel.getAttribute('data-tab-panel') === target) {
                    panel.classList.remove('hidden');
                } else {
                    panel.classList.add('hidden');
                }
            });
        });
    });
});
</script>
@endpush
@endsection

