<header class="sticky top-0 z-40 border-b border-gray-200 bg-white shadow-xs">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <!-- Top Row: Logo, Search Bar, User Actions -->
        <div class="flex h-16 items-center justify-between gap-4">
            <!-- Brand Logo -->
            <a href="{{ route('home') }}" class="flex items-center text-2xl font-extrabold tracking-tight text-gray-900">
                <span>Shoe</span><span class="text-primary">Store</span>
            </a>

            <!-- Desktop Search Bar -->
            <form action="{{ route('products.index') }}" method="GET" class="hidden flex-1 max-w-xl md:flex">
                <div class="relative w-full">
                    <input
                        type="search"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="Search shoes, slippers..."
                        class="w-full rounded-full border border-gray-300 bg-gray-50 py-2 pl-4 pr-10 text-sm text-gray-900 placeholder-gray-400 focus:border-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary/20"
                    >
                    <button type="submit" class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-gray-400 hover:text-primary" aria-label="Search">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 103.5 10.5a7.5 7.5 0 0013.15 6.15z" />
                        </svg>
                    </button>
                </div>
            </form>

            <!-- Right Icons: Account, Wishlist, Cart, Mobile Menu Toggle -->
            <div class="flex items-center gap-3 sm:gap-5">
                @auth
                    <div class="relative" id="user-dropdown-wrapper">
                        <button type="button" id="user-menu-button" class="flex items-center gap-1.5 text-sm font-medium text-gray-700 hover:text-primary">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                            <span class="hidden sm:inline">{{ Str::words(auth()->user()->name, 1, '') }}</span>
                            <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>

                        <div id="user-dropdown-menu" class="absolute right-0 mt-2 hidden w-52 rounded-xl border border-gray-100 bg-white py-2 shadow-lg">
                            <div class="border-b border-gray-100 px-4 py-2">
                                <p class="truncate text-xs font-semibold text-gray-900">{{ auth()->user()->name }}</p>
                                <p class="truncate text-xs text-gray-500">{{ auth()->user()->email }}</p>
                            </div>
                            @if (auth()->user()->isAdmin())
                                <a href="{{ route('admin.dashboard') }}" class="block px-4 py-2 text-sm font-medium text-admin hover:bg-blue-50">
                                    Admin Dashboard
                                </a>
                            @endif
                            <a href="{{ route('account.index') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">My Account</a>
                            <a href="{{ route('orders.index') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">My Orders</a>
                            <a href="{{ route('wishlist.index') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">My Wishlist</a>
                            <form action="{{ route('logout') }}" method="POST" class="border-t border-gray-100 mt-1 pt-1">
                                @csrf
                                <button type="submit" class="block w-full px-4 py-2 text-left text-sm font-medium text-red-600 hover:bg-red-50">
                                    Sign Out
                                </button>
                            </form>
                        </div>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="flex items-center gap-1.5 text-sm font-medium text-gray-700 hover:text-primary" title="Account">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                        <span class="hidden sm:inline">Sign In</span>
                    </a>
                @endauth

                <!-- Wishlist Link -->
                <a href="{{ auth()->check() ? route('wishlist.index') : route('login') }}" class="relative flex items-center text-gray-700 hover:text-primary" title="Wishlist">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                    </svg>
                    @auth
                        @php
                            $wishlistCount = auth()->user()->wishlists()->count();
                        @endphp
                        <span id="header-wishlist-count" class="ml-1 inline-flex h-4 min-w-4 items-center justify-center rounded-full bg-gray-900 px-1 text-[10px] font-bold text-white">
                            {{ $wishlistCount }}
                        </span>
                    @endauth
                </a>

                <!-- Cart Link -->
                <a href="{{ route('cart.index') }}" class="relative flex items-center text-gray-700 hover:text-primary" title="Shopping Cart">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                    @php
                        $cartCount = collect(session('cart', []))->sum('quantity');
                    @endphp
                    <span id="header-cart-count" class="-top-2 -right-2.5 ml-1 inline-flex h-4 min-w-4 items-center justify-center rounded-full bg-primary px-1 text-[10px] font-bold text-white">
                        {{ $cartCount }}
                    </span>
                </a>

                <!-- Mobile Navigation Button -->
                <button type="button" id="mobile-menu-toggle" class="rounded-lg p-1.5 text-gray-700 hover:bg-gray-100 md:hidden" aria-label="Toggle Menu">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
            </div>
        </div>

        <!-- Secondary Row: Main Navigation Links -->
        <nav class="hidden border-t border-gray-100 py-2.5 md:flex md:items-center md:justify-center md:gap-8">
            <a href="{{ route('home') }}" class="text-sm font-medium {{ request()->routeIs('home') ? 'text-primary font-semibold' : 'text-gray-700 hover:text-primary' }}">Home</a>
            <a href="{{ route('products.index', ['category' => 'mens-shoes']) }}" class="text-sm font-medium text-gray-700 hover:text-primary">Men</a>
            <a href="{{ route('products.index', ['category' => 'womens-shoes']) }}" class="text-sm font-medium text-gray-700 hover:text-primary">Women</a>
            <a href="{{ route('products.index', ['category' => 'kids-shoes']) }}" class="text-sm font-medium text-gray-700 hover:text-primary">Kids</a>
            <a href="{{ route('products.index', ['category' => 'running-shoes']) }}" class="text-sm font-medium text-gray-700 hover:text-primary">Shoes</a>
            <a href="{{ route('products.index', ['category' => 'slippers']) }}" class="text-sm font-medium text-gray-700 hover:text-primary">Slippers</a>
            <a href="{{ route('products.index') }}" class="text-sm font-medium text-gray-700 hover:text-primary">Brands</a>
            <a href="{{ route('products.index', ['offers' => 1]) }}" class="text-sm font-semibold text-primary hover:text-red-700">Offers</a>
        </nav>

        <!-- Mobile Menu Drawer -->
        <div id="mobile-menu-panel" class="hidden border-t border-gray-100 py-3 md:hidden">
            <form action="{{ route('products.index') }}" method="GET" class="mb-3">
                <input
                    type="search"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="Search shoes, slippers..."
                    class="w-full rounded-lg border border-gray-300 bg-gray-50 px-3.5 py-2 text-sm text-gray-900 focus:border-primary focus:bg-white focus:outline-none"
                >
            </form>
            <div class="flex flex-col space-y-2">
                <a href="{{ route('home') }}" class="rounded-lg px-2 py-1.5 text-sm font-medium text-gray-900 hover:bg-gray-50">Home</a>
                <a href="{{ route('products.index', ['category' => 'mens-shoes']) }}" class="rounded-lg px-2 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50">Men</a>
                <a href="{{ route('products.index', ['category' => 'womens-shoes']) }}" class="rounded-lg px-2 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50">Women</a>
                <a href="{{ route('products.index', ['category' => 'kids-shoes']) }}" class="rounded-lg px-2 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50">Kids</a>
                <a href="{{ route('products.index', ['category' => 'running-shoes']) }}" class="rounded-lg px-2 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50">Shoes</a>
                <a href="{{ route('products.index', ['category' => 'slippers']) }}" class="rounded-lg px-2 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50">Slippers</a>
                <a href="{{ route('products.index', ['offers' => 1]) }}" class="rounded-lg px-2 py-1.5 text-sm font-semibold text-primary hover:bg-red-50">Offers</a>
            </div>
        </div>
    </div>
</header>

