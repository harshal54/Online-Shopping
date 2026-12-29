<aside class="w-full lg:w-64 shrink-0">
    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-2xs">
        <!-- Customer Profile Header -->
        <div class="flex items-center gap-3 border-b border-gray-100 pb-4">
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-red-50 text-base font-extrabold text-primary">
                {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
            </div>
            <div class="min-w-0">
                <p class="truncate text-sm font-extrabold text-gray-900">{{ auth()->user()->name }}</p>
                <p class="truncate text-xs text-gray-500">{{ auth()->user()->email }}</p>
            </div>
        </div>

        <!-- Account Navigation Links -->
        <nav class="mt-4 space-y-1 text-sm">
            <a
                href="{{ route('account.index') }}"
                class="flex items-center gap-2.5 rounded-xl px-3.5 py-2.5 font-semibold transition {{ request()->routeIs('account.index') ? 'bg-primary text-white shadow-xs' : 'text-gray-700 hover:bg-gray-50 hover:text-primary' }}"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                </svg>
                <span>Account Overview</span>
            </a>

            <a
                href="{{ route('orders.index') }}"
                class="flex items-center gap-2.5 rounded-xl px-3.5 py-2.5 font-semibold transition {{ request()->routeIs('orders.*') || request()->routeIs('account.orders') ? 'bg-primary text-white shadow-xs' : 'text-gray-700 hover:bg-gray-50 hover:text-primary' }}"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                </svg>
                <span>My Orders</span>
            </a>

            <a
                href="{{ route('account.profile') }}"
                class="flex items-center gap-2.5 rounded-xl px-3.5 py-2.5 font-semibold transition {{ request()->routeIs('account.profile') ? 'bg-primary text-white shadow-xs' : 'text-gray-700 hover:bg-gray-50 hover:text-primary' }}"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                </svg>
                <span>Profile &amp; Password</span>
            </a>

            <a
                href="{{ route('account.addresses') }}"
                class="flex items-center gap-2.5 rounded-xl px-3.5 py-2.5 font-semibold transition {{ request()->routeIs('account.addresses') ? 'bg-primary text-white shadow-xs' : 'text-gray-700 hover:bg-gray-50 hover:text-primary' }}"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
                <span>Saved Addresses</span>
            </a>

            <a
                href="{{ route('account.wishlist') }}"
                class="flex items-center gap-2.5 rounded-xl px-3.5 py-2.5 font-semibold transition {{ request()->routeIs('wishlist.*') || request()->routeIs('account.wishlist') ? 'bg-primary text-white shadow-xs' : 'text-gray-700 hover:bg-gray-50 hover:text-primary' }}"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                </svg>
                <span>My Wishlist</span>
            </a>

            <form action="{{ route('logout') }}" method="POST" class="pt-2 border-t border-gray-100">
                @csrf
                <button
                    type="submit"
                    class="flex w-full items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-left font-semibold text-red-600 hover:bg-red-50 transition"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                    </svg>
                    <span>Sign Out</span>
                </button>
            </form>
        </nav>
    </div>
</aside>

