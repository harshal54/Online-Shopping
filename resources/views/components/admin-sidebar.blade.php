<aside id="admin-sidebar" class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col bg-[#0f172a] text-slate-300 transition-transform duration-200 lg:static lg:translate-x-0 -translate-x-full">
    <!-- Brand Header -->
    <div class="flex h-16 items-center justify-between border-b border-slate-800 px-6">
        <a href="{{ route('admin.dashboard') }}" class="flex flex-col">
            <div class="text-xl font-extrabold tracking-tight text-white">
                <span>Shoe</span><span class="text-primary">Store</span>
            </div>
            <span class="text-[11px] font-medium text-slate-400 -mt-1">Admin</span>
        </a>
        <button type="button" id="admin-sidebar-close" class="rounded-lg p-1 text-slate-400 hover:bg-slate-800 hover:text-white lg:hidden">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <!-- Navigation Links -->
    <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4 text-sm font-medium">
        <a href="{{ route('admin.dashboard') }}"
           class="flex items-center gap-3 rounded-lg px-3.5 py-2.5 transition {{ request()->routeIs('admin.dashboard') ? 'bg-admin text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
            </svg>
            <span>Dashboard</span>
        </a>

        <a href="{{ route('admin.products.index') }}"
           class="flex items-center gap-3 rounded-lg px-3.5 py-2.5 transition {{ request()->routeIs('admin.products.*') ? 'bg-admin text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
            </svg>
            <span>Products</span>
        </a>

        <a href="{{ route('admin.categories.index') }}"
           class="flex items-center gap-3 rounded-lg px-3.5 py-2.5 transition {{ request()->routeIs('admin.categories.*') ? 'bg-admin text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h16M4 18h16" />
            </svg>
            <span>Categories</span>
        </a>

        <a href="{{ route('admin.sizes.index') }}"
           class="flex items-center gap-3 rounded-lg px-3.5 py-2.5 transition {{ request()->routeIs('admin.sizes.*') ? 'bg-admin text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
            </svg>
            <span>Sizes</span>
        </a>

        <a href="{{ route('admin.orders.index') }}"
           class="flex items-center gap-3 rounded-lg px-3.5 py-2.5 transition {{ request()->routeIs('admin.orders.*') ? 'bg-admin text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
            </svg>
            <span>Orders</span>
        </a>

        <a href="{{ route('admin.payments.index') }}"
           class="flex items-center gap-3 rounded-lg px-3.5 py-2.5 transition {{ request()->routeIs('admin.payments.*') ? 'bg-admin text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
            </svg>
            <span>Payments</span>
        </a>

        <a href="{{ route('admin.customers.index') }}"
           class="flex items-center gap-3 rounded-lg px-3.5 py-2.5 transition {{ request()->routeIs('admin.customers.*') ? 'bg-admin text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
            </svg>
            <span>Customers</span>
        </a>

        <a href="{{ route('admin.inventory.index') }}"
           class="flex items-center gap-3 rounded-lg px-3.5 py-2.5 transition {{ request()->routeIs('admin.inventory.*') ? 'bg-admin text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4" />
            </svg>
            <span>Inventory</span>
        </a>

        <a href="{{ route('admin.reports.index') }}"
           class="flex items-center gap-3 rounded-lg px-3.5 py-2.5 transition {{ request()->routeIs('admin.reports.*') ? 'bg-admin text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
            </svg>
            <span>Reports</span>
        </a>

        @php
            $sidebarUnreadCount = auth()->user() ? auth()->user()->unreadNotifications()->count() : 0;
        @endphp
        <a href="{{ route('admin.notifications.index') }}"
           class="flex items-center justify-between rounded-lg px-3.5 py-2.5 transition {{ request()->routeIs('admin.notifications.*') ? 'bg-admin text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
            <span class="flex items-center gap-3">
                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                </svg>
                <span>Order Notifications</span>
            </span>
            @if($sidebarUnreadCount > 0)
                <span class="rounded-full bg-red-600 px-2 py-0.5 text-[10px] font-extrabold text-white">
                    {{ $sidebarUnreadCount }}
                </span>
            @endif
        </a>

        <a href="{{ route('admin.settings.delivery') }}"
           class="flex items-center gap-3 rounded-lg px-3.5 py-2.5 transition {{ request()->routeIs('admin.settings.*') ? 'bg-admin text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0" />
            </svg>
            <span>Delivery Charges</span>
        </a>
    </nav>

    <!-- Bottom Storefront Link -->
    <div class="border-t border-slate-800 p-4">
        <a href="{{ route('home') }}" class="flex items-center justify-center gap-2 rounded-lg bg-slate-800 px-3 py-2 text-xs font-semibold text-slate-200 hover:bg-slate-700">
            <span>View Storefront</span>
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
            </svg>
        </a>
    </div>
</aside>
