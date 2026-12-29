@extends('layouts.app')

@section('meta_title', 'ShoeStore — Step Into New Style | Shoes & Slippers Online')
@section('meta_description', 'Shop premium men, women, and kids shoes, running shoes, slippers, and sandals at ShoeStore. Free shipping on orders above ₹499.')

@section('content')
<!-- Hero Banner Section (Matching Home Page Mockup) -->
<section class="mx-auto max-w-7xl px-4 pt-6 sm:px-6 lg:px-8">
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-neutral-900 via-neutral-800 to-stone-700 text-white shadow-md">
        <div class="grid grid-cols-1 items-center gap-8 px-6 py-12 sm:px-12 lg:grid-cols-2 lg:py-16">
            <div class="space-y-5">
                <span class="inline-block rounded-full bg-white/10 px-3.5 py-1 text-xs font-semibold uppercase tracking-wider text-amber-300">
                    New Season Collection
                </span>
                <h1 class="text-4xl font-extrabold tracking-tight sm:text-5xl leading-tight">
                    Step Into<br>New Style
                </h1>
                <p class="max-w-md text-base text-gray-200 sm:text-lg">
                    Premium Shoes &amp; Slippers for Every Occasion. Engineered for comfort and everyday performance.
                </p>
                <div class="pt-2">
                    <a href="{{ route('products.index') }}" class="inline-flex items-center justify-center rounded-lg bg-primary px-7 py-3.5 text-sm font-bold text-white shadow-md hover:bg-red-700 transition">
                        Shop Now
                    </a>
                </div>
            </div>

            <div class="flex justify-center">
                <img
                    src="https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=900&q=80"
                    alt="Premium Running Shoe"
                    class="h-64 w-full max-w-md rounded-xl object-cover shadow-2xl sm:h-80"
                >
            </div>
        </div>
    </div>
</section>

<!-- Trust Feature Strip -->
<section class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
    <div class="grid grid-cols-2 gap-4 rounded-xl border border-gray-200 bg-white p-5 shadow-2xs lg:grid-cols-4">
        <div class="flex items-center gap-3.5">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-gray-100 text-gray-800">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4" />
                </svg>
            </div>
            <div>
                <p class="text-sm font-bold text-gray-900">Free Shipping</p>
                <p class="text-xs text-gray-500">On all orders above ₹499</p>
            </div>
        </div>

        <div class="flex items-center gap-3.5">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-gray-100 text-gray-800">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
            </div>
            <div>
                <p class="text-sm font-bold text-gray-900">Easy Returns</p>
                <p class="text-xs text-gray-500">7 days return policy</p>
            </div>
        </div>

        <div class="flex items-center gap-3.5">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-gray-100 text-gray-800">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                </svg>
            </div>
            <div>
                <p class="text-sm font-bold text-gray-900">Secure Payment</p>
                <p class="text-xs text-gray-500">100% secure checkout</p>
            </div>
        </div>

        <div class="flex items-center gap-3.5">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-gray-100 text-gray-800">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" />
                </svg>
            </div>
            <div>
                <p class="text-sm font-bold text-gray-900">Best Quality</p>
                <p class="text-xs text-gray-500">Premium products</p>
            </div>
        </div>
    </div>
</section>

<!-- Shop by Category Section -->
<section class="mx-auto max-w-7xl px-4 py-4 sm:px-6 lg:px-8">
    <div class="flex items-center justify-between">
        <h2 class="text-xl font-extrabold text-gray-900 sm:text-2xl">Shop by Category</h2>
        <a href="{{ route('products.index') }}" class="text-sm font-semibold text-primary hover:underline">View All &rarr;</a>
    </div>

    <div class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-4">
        @foreach ($categories ?? [] as $category)
            <a href="{{ route('products.category', $category->slug) }}" class="group flex flex-col rounded-2xl border border-gray-200 bg-white p-4 text-center shadow-2xs hover:shadow-md transition">
                <div class="h-36 sm:h-40 aspect-[3/2] w-full overflow-hidden rounded-xl bg-gray-100">
                    <img src="{{ $category->imageUrl() }}" alt="{{ $category->name }}" class="h-full w-full object-cover object-center group-hover:scale-105 transition duration-300">
                </div>
                <h3 class="mt-3 text-sm font-bold text-gray-900 group-hover:text-primary">{{ $category->name }}</h3>
                <p class="text-xs text-gray-400">{{ $category->products_count ?? 0 }} products</p>
            </a>
        @endforeach
    </div>
</section>

<!-- Featured Products Section -->
@if (isset($featuredProducts) && $featuredProducts->isNotEmpty())
<section class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-xl font-extrabold text-gray-900 sm:text-2xl">Featured Products</h2>
            <p class="text-xs text-gray-500">Handpicked footwear for style and comfort</p>
        </div>
        <a href="{{ route('products.index') }}" class="text-sm font-semibold text-primary hover:underline">Shop All &rarr;</a>
    </div>

    <div class="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($featuredProducts as $product)
            <x-product-card :product="$product" :wishlistedIds="$wishlistedIds ?? []" />
        @endforeach
    </div>
</section>
@endif

<!-- Best Sellers Section -->
@if (isset($bestSellers) && $bestSellers->isNotEmpty())
<section class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-xl font-extrabold text-gray-900 sm:text-2xl">Best Sellers</h2>
            <p class="text-xs text-gray-500">Most popular shoes &amp; slippers loved by our customers</p>
        </div>
        <a href="{{ route('products.index', ['sort' => 'popular']) }}" class="text-sm font-semibold text-primary hover:underline">View More &rarr;</a>
    </div>

    <div class="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($bestSellers as $product)
            <x-product-card :product="$product" :wishlistedIds="$wishlistedIds ?? []" />
        @endforeach
    </div>
</section>
@endif

<!-- New Arrivals Section -->
@if (isset($newArrivals) && $newArrivals->isNotEmpty())
<section class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-xl font-extrabold text-gray-900 sm:text-2xl">New Arrivals</h2>
            <p class="text-xs text-gray-500">Fresh styles just added to the store</p>
        </div>
        <a href="{{ route('products.index', ['sort' => 'newest']) }}" class="text-sm font-semibold text-primary hover:underline">Explore New &rarr;</a>
    </div>

    <div class="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($newArrivals as $product)
            <x-product-card :product="$product" :wishlistedIds="$wishlistedIds ?? []" />
        @endforeach
    </div>
</section>
@endif

<!-- Special Offers Section -->
@if (isset($specialOffers) && $specialOffers->isNotEmpty())
<section class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-xl font-extrabold text-gray-900 sm:text-2xl">Special Offers</h2>
            <p class="text-xs text-gray-500">Limited-time deals on top footwear brands</p>
        </div>
        <a href="{{ route('products.index', ['offers' => 1]) }}" class="text-sm font-semibold text-primary hover:underline">All Offers &rarr;</a>
    </div>

    <div class="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($specialOffers as $product)
            <x-product-card :product="$product" :wishlistedIds="$wishlistedIds ?? []" />
        @endforeach
    </div>
</section>
@endif
@endsection
