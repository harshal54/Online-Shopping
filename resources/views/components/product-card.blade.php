@props([
    'product',
    'wishlistedIds' => [],
])

@php
    /** @var \App\Models\Product $product */
    $isWishlisted = in_array($product->id, $wishlistedIds, true);
    $totalStock = $product->totalStock();
    $stockStatus = $product->stockStatus();
    $stockLabel = $product->stockStatusLabel();
    // Deterministic review count for display
    $reviewCount = 24 + (($product->id * 17) % 120);
@endphp

<div class="group relative flex flex-col rounded-2xl border border-gray-200 bg-white p-3.5 shadow-2xs hover:shadow-md transition">
    <!-- Wishlist Toggle Button -->
    <form
        action="{{ route('wishlist.toggle', $product) }}"
        method="POST"
        data-wishlist-form
        class="absolute top-5 right-5 z-10"
    >
        @csrf
        <button
            type="submit"
            data-wishlist-btn
            aria-label="Toggle Wishlist"
            class="flex h-8 w-8 items-center justify-center rounded-full bg-white/90 shadow-xs hover:bg-white transition {{ $isWishlisted ? 'text-primary' : 'text-gray-400 hover:text-primary' }}"
        >
            <svg class="h-4 w-4" fill="{{ $isWishlisted ? 'currentColor' : 'none' }}" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
            </svg>
        </button>
    </form>

    <!-- Product Image -->
    <a href="{{ route('products.show', $product->slug) }}" class="block h-44 sm:h-48 aspect-[4/3] w-full overflow-hidden rounded-xl bg-gray-100">
        <img
            src="{{ $product->primaryImageUrl() }}"
            alt="{{ $product->name }}"
            class="h-full w-full object-cover object-center group-hover:scale-105 transition duration-300"
            loading="lazy"
        >
    </a>

    <!-- Product Details -->
    <div class="mt-3 flex flex-1 flex-col">
        <div class="flex items-center justify-between gap-2">
            <span class="text-[11px] font-bold uppercase tracking-wider text-gray-400">
                {{ $product->brand ?? $product->category?->name ?? 'ShoeStore' }}
            </span>
            <x-status-badge :status="$stockStatus" :label="$stockLabel" />
        </div>

        <a href="{{ route('products.show', $product->slug) }}" class="mt-1 line-clamp-1 text-sm font-bold text-gray-900 group-hover:text-primary">
            {{ $product->name }}
        </a>

        <!-- Pricing & Discount Badge -->
        <div class="mt-1.5 flex flex-wrap items-center gap-2">
            <span class="text-base font-extrabold text-gray-900">₹{{ number_format($product->effectivePrice(), 0) }}</span>
            @if ($product->hasDiscount())
                <span class="text-xs text-gray-400 line-through">₹{{ number_format((float) $product->price, 0) }}</span>
                <span class="rounded bg-red-50 px-1.5 py-0.5 text-[10px] font-bold text-primary">
                    {{ $product->discountPercentage() }}% OFF
                </span>
            @endif
        </div>

        <!-- Rating Stars -->
        <div class="mt-1.5 flex items-center gap-1 text-xs text-amber-400">
            <span>★★★★★</span>
            <span class="text-[11px] text-gray-400">({{ $reviewCount }})</span>
        </div>

        <!-- Available Sizes Pills (Matching Product Listing Mockup) -->
        @if ($product->relationLoaded('variants') && $product->variants->isNotEmpty())
            <div class="mt-2.5 flex flex-wrap gap-1 pt-1">
                @foreach ($product->variants->sortBy(fn ($v) => (int) ($v->size?->name ?? 0)) as $variant)
                    @php
                        $inStock = $variant->availableQuantity() > 0;
                    @endphp
                    <a
                        href="{{ route('products.show', ['product' => $product->slug, 'size' => $variant->size?->name]) }}"
                        class="inline-flex h-6 min-w-6 items-center justify-center rounded border px-1.5 text-[11px] font-semibold transition {{ $inStock ? 'border-gray-200 bg-gray-50 text-gray-700 hover:border-gray-900 hover:bg-gray-900 hover:text-white' : 'border-gray-100 bg-gray-50/50 text-gray-300 line-through cursor-not-allowed' }}"
                        title="{{ $inStock ? 'Size '.$variant->size?->name.' ('.$variant->availableQuantity().' in stock)' : 'Size '.$variant->size?->name.' Out of Stock' }}"
                    >
                        {{ $variant->size?->name }}
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</div>

