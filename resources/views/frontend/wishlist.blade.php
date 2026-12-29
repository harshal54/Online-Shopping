@extends('layouts.app')

@section('meta_title', 'My Wishlist — ShoeStore')

@section('content')
<div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-extrabold text-gray-900">My Wishlist</h1>
            <p class="text-xs text-gray-500">Saved shoes and slippers you love</p>
        </div>
        <a href="{{ route('products.index') }}" class="text-xs font-semibold text-primary hover:underline">
            &larr; Continue Shopping
        </a>
    </div>

    @if ($products->isNotEmpty())
        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($products as $product)
                <div class="flex flex-col rounded-2xl border border-gray-200 bg-white p-4 shadow-2xs">
                    <a href="{{ route('products.show', $product->slug) }}" class="block h-44 sm:h-48 aspect-[4/3] w-full overflow-hidden rounded-xl bg-gray-100">
                        <img src="{{ $product->primaryImageUrl() }}" alt="{{ $product->name }}" class="h-full w-full object-cover object-center hover:scale-105 transition">
                    </a>

                    <div class="mt-3 flex-1">
                        <p class="text-[11px] font-bold uppercase text-gray-400">{{ $product->brand ?? 'ShoeStore' }}</p>
                        <a href="{{ route('products.show', $product->slug) }}" class="mt-0.5 block text-sm font-bold text-gray-900 hover:text-primary">
                            {{ $product->name }}
                        </a>
                        <div class="mt-1.5 flex items-center gap-2">
                            <span class="text-base font-extrabold text-gray-900">₹{{ number_format($product->effectivePrice(), 0) }}</span>
                            @if ($product->hasDiscount())
                                <span class="text-xs text-gray-400 line-through">₹{{ number_format((float) $product->price, 0) }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="mt-4 space-y-2 pt-3 border-t border-gray-100">
                        <form action="{{ route('wishlist.move-to-cart', $product) }}" method="POST" class="space-y-2">
                            @csrf
                            <select name="variant_id" class="w-full rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-gray-800 focus:border-primary focus:outline-none">
                                @foreach ($product->variants as $v)
                                    <option value="{{ $v->id }}" @disabled($v->availableQuantity() <= 0)>
                                        Size {{ $v->size?->name }} — {{ $v->availableQuantity() > 0 ? 'In Stock ('.$v->availableQuantity().')' : 'Out of Stock' }}
                                    </option>
                                @endforeach
                            </select>

                            <button
                                type="submit"
                                @disabled($product->totalStock() <= 0)
                                class="w-full rounded-lg bg-primary px-3 py-2 text-xs font-bold text-white hover:bg-red-700 disabled:bg-gray-300 disabled:text-gray-500 transition"
                            >
                                {{ $product->totalStock() > 0 ? 'Move to Cart' : 'Out of Stock' }}
                            </button>
                        </form>

                        <form action="{{ route('wishlist.remove', $product) }}" method="POST">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="w-full rounded-lg border border-gray-200 py-1.5 text-xs font-semibold text-gray-500 hover:bg-red-50 hover:text-red-600">
                                Remove
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div class="rounded-2xl border border-gray-200 bg-white p-12 text-center shadow-2xs">
            <h2 class="text-lg font-bold text-gray-900">Your wishlist is empty</h2>
            <p class="mt-1 text-sm text-gray-500">Tap the heart icon on any product to save it for later.</p>
            <a href="{{ route('products.index') }}" class="mt-5 inline-flex items-center rounded-xl bg-primary px-6 py-3 text-sm font-bold text-white hover:bg-red-700">
                Explore Products
            </a>
        </div>
    @endif
</div>
@endsection

