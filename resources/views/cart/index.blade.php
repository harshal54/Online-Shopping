@extends('layouts.app')

@section('meta_title', 'Shopping Cart — ShoeStore')

@section('content')
<div class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8">
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-extrabold text-gray-900">
            Shopping Cart
            <span class="text-base font-normal text-gray-400">({{ $cart['count'] }} {{ Str::plural('item', $cart['count']) }})</span>
        </h1>

        @if ($cart['items']->isNotEmpty())
            <form action="{{ route('cart.clear') }}" method="POST" data-confirm="Clear all items from your shopping cart?">
                @csrf
                @method('DELETE')
                <button type="submit" class="text-xs font-semibold text-gray-400 hover:text-red-600">
                    Clear Cart
                </button>
            </form>
        @endif
    </div>

    @if ($cart['items']->isNotEmpty())
        <!-- Cart Items Card (Matching Shopping Cart Page Mockup) -->
        <div class="space-y-4">
            @foreach ($cart['items'] as $item)
                <div class="flex flex-col gap-4 rounded-2xl border border-gray-200 bg-white p-5 shadow-2xs sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-4">
                        <a href="{{ route('products.show', $item['slug']) }}" class="h-20 w-24 shrink-0 overflow-hidden rounded-xl border border-gray-100 bg-gray-50">
                            <img src="{{ $item['image_url'] }}" alt="{{ $item['name'] }}" class="h-full w-full object-cover">
                        </a>
                        <div>
                            <a href="{{ route('products.show', $item['slug']) }}" class="text-base font-bold text-gray-900 hover:text-primary">
                                {{ $item['name'] }}
                            </a>
                            <p class="mt-0.5 text-xs text-gray-500">
                                Size: <span class="font-semibold text-gray-800">{{ $item['size'] }}</span>
                                @if ($item['color'])
                                    &nbsp;|&nbsp; {{ $item['color'] }}
                                @endif
                            </p>
                            <div class="mt-1.5 flex items-center gap-2">
                                <span class="text-sm font-extrabold text-gray-900">₹{{ number_format($item['price'], 0) }}</span>
                                @if ($item['regular_price'] > $item['price'])
                                    <span class="text-xs text-gray-400 line-through">₹{{ number_format($item['regular_price'], 0) }}</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Quantity Stepper, Subtotal & Remove -->
                    <div class="flex items-center justify-between gap-6 sm:justify-end">
                        <form action="{{ route('cart.update', $item['variant_id']) }}" method="POST" class="inline-flex items-center rounded-xl border border-gray-300 bg-white">
                            @csrf
                            @method('PATCH')
                            <button
                                type="submit"
                                name="quantity"
                                value="{{ $item['quantity'] - 1 }}"
                                class="px-3 py-1.5 text-sm font-bold text-gray-600 hover:bg-gray-100 rounded-l-xl"
                                aria-label="Decrease quantity"
                            >
                                &minus;
                            </button>
                            <span class="w-10 border-x border-gray-200 py-1.5 text-center text-xs font-bold text-gray-900">
                                {{ $item['quantity'] }}
                            </span>
                            <button
                                type="submit"
                                name="quantity"
                                value="{{ $item['quantity'] + 1 }}"
                                @disabled($item['quantity'] >= $item['available_quantity'])
                                class="px-3 py-1.5 text-sm font-bold text-gray-600 hover:bg-gray-100 disabled:opacity-40 rounded-r-xl"
                                aria-label="Increase quantity"
                            >
                                +
                            </button>
                        </form>

                        <div class="w-24 text-right">
                            <span class="text-base font-extrabold text-gray-900">₹{{ number_format($item['subtotal'], 0) }}</span>
                        </div>

                        <form action="{{ route('cart.remove', $item['variant_id']) }}" method="POST">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded-lg p-1.5 text-gray-400 hover:bg-red-50 hover:text-red-600" title="Remove Item">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                </svg>
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Order Summary Card (Matching Shopping Cart Page Mockup) -->
        <div class="mt-8 rounded-2xl border border-gray-200 bg-white p-6 shadow-2xs">
            <h2 class="text-lg font-extrabold text-gray-900 border-b border-gray-100 pb-3">Order Summary</h2>

            <div class="mt-4 space-y-2.5 text-sm">
                <div class="flex justify-between text-gray-600">
                    <span>Subtotal</span>
                    <span class="font-semibold text-gray-900">₹{{ number_format($cart['subtotal'], 0) }}</span>
                </div>

                @if ($cart['discount'] > 0)
                    <div class="flex justify-between text-emerald-600">
                        <span>Discount Savings</span>
                        <span class="font-semibold">-₹{{ number_format($cart['discount'], 0) }}</span>
                    </div>
                @endif

                <div class="flex justify-between text-gray-600">
                    <div>
                        <span>Shipping</span>
                        <p class="text-xs text-gray-400">Free shipping on orders above ₹499</p>
                    </div>
                    <span class="font-semibold text-gray-900">₹{{ number_format($cart['shipping'], 0) }}</span>
                </div>

                <div class="flex justify-between border-t border-gray-100 pt-3 text-lg font-extrabold text-gray-900">
                    <span>Total</span>
                    <span>₹{{ number_format($cart['total'], 0) }}</span>
                </div>
            </div>

            <div class="mt-6 space-y-3">
                <a
                    href="{{ route('checkout.index') }}"
                    class="block w-full rounded-xl bg-primary py-3.5 text-center text-sm font-bold text-white shadow-sm hover:bg-red-700 transition"
                >
                    Proceed to Checkout
                </a>

                <div class="text-center">
                    <a href="{{ route('products.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-gray-600 hover:text-primary">
                        <span>&larr; Continue Shopping</span>
                    </a>
                </div>
            </div>
        </div>
    @else
        <!-- Empty Cart State -->
        <div class="rounded-2xl border border-gray-200 bg-white p-12 text-center shadow-2xs">
            <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-gray-100 text-gray-400">
                <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                </svg>
            </div>
            <h2 class="mt-4 text-lg font-bold text-gray-900">Your shopping cart is empty</h2>
            <p class="mt-1 text-sm text-gray-500">Explore our collection of shoes and slippers to add items to your cart.</p>
            <a href="{{ route('products.index') }}" class="mt-5 inline-flex items-center rounded-xl bg-primary px-6 py-3 text-sm font-bold text-white hover:bg-red-700 transition">
                Browse Shoes &amp; Slippers
            </a>
        </div>
    @endif
</div>
@endsection

