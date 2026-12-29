@props([
    'title' => 'Dashboard',
])

<header class="sticky top-0 z-30 flex h-16 items-center justify-between border-b border-gray-200 bg-white px-4 shadow-2xs sm:px-6 lg:px-8">
    <div class="flex items-center gap-3">
        <button type="button" id="admin-sidebar-open" class="rounded-lg p-2 text-gray-600 hover:bg-gray-100 lg:hidden" aria-label="Open Sidebar">
            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
        </button>
        <h1 class="text-lg font-bold text-gray-900 sm:text-xl">{{ $title }}</h1>
    </div>

    <div class="flex items-center gap-4">
        @php
            $adminUser = auth()->user();
            $unreadNotificationsCount = $adminUser ? $adminUser->unreadNotifications()->count() : 0;
            $recentNotifications = $adminUser ? $adminUser->notifications()->latest()->limit(6)->get() : collect();
        @endphp

        <!-- Order Notification Bell & Dropdown -->
        <div class="relative" id="admin-notification-wrapper">
            <button type="button" id="admin-notification-btn" class="relative inline-flex items-center justify-center rounded-lg border border-gray-200 bg-white p-2 text-gray-600 transition hover:bg-gray-50 hover:text-admin" aria-label="Order Notifications">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                </svg>
                @if($unreadNotificationsCount > 0)
                    <span class="absolute -top-1.5 -right-1.5 inline-flex min-w-[18px] items-center justify-center rounded-full bg-red-600 px-1 py-0.5 text-[10px] font-extrabold leading-none text-white">
                        {{ $unreadNotificationsCount > 99 ? '99+' : $unreadNotificationsCount }}
                    </span>
                @endif
            </button>

            <div id="admin-notification-dropdown" class="absolute right-0 mt-2 hidden w-80 sm:w-96 origin-top-right overflow-hidden rounded-xl border border-gray-200 bg-white shadow-xl z-50">
                <div class="flex items-center justify-between border-b border-gray-100 bg-slate-50 px-4 py-3">
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-extrabold uppercase tracking-wider text-gray-900">Order Notifications</span>
                        @if($unreadNotificationsCount > 0)
                            <span class="rounded-full bg-red-100 px-2 py-0.5 text-[10px] font-bold text-red-700">{{ $unreadNotificationsCount }} new</span>
                        @endif
                    </div>
                    @if($unreadNotificationsCount > 0)
                        <form action="{{ route('admin.notifications.read-all') }}" method="POST">
                            @csrf
                            <button type="submit" class="text-[11px] font-bold text-admin hover:underline">Mark all read</button>
                        </form>
                    @endif
                </div>

                <div class="max-h-80 divide-y divide-gray-100 overflow-y-auto">
                    @forelse($recentNotifications as $notification)
                        @php
                            $nData = $notification->data;
                            $isUnread = is_null($notification->read_at);
                        @endphp
                        <form action="{{ route('admin.notifications.read', $notification->id) }}" method="POST" class="block">
                            @csrf
                            <button type="submit" class="w-full px-4 py-3 text-left transition hover:bg-gray-50 {{ $isUnread ? 'bg-blue-50/50' : '' }}">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-extrabold text-gray-900">
                                        {{ $nData['customer_name'] ?? 'Customer' }} • #{{ $nData['order_number'] ?? '' }}
                                    </span>
                                    <span class="text-[10px] font-semibold uppercase {{ ($nData['payment_method'] ?? '') === 'cod' ? 'text-amber-700' : 'text-emerald-700' }}">
                                        {{ strtoupper($nData['payment_method'] ?? 'ONLINE') }}
                                    </span>
                                </div>
                                <p class="mt-0.5 text-xs text-gray-700 line-clamp-2">
                                    Ordered: <span class="font-semibold text-gray-900">{{ $nData['items_summary'] ?? 'Order items' }}</span>
                                </p>
                                <div class="mt-1 flex items-center justify-between text-[11px] text-gray-500">
                                    <span class="font-bold text-gray-800">₹{{ number_format((float) ($nData['total_amount'] ?? 0), 2) }}</span>
                                    <span>{{ $notification->created_at->diffForHumans() }}</span>
                                </div>
                            </button>
                        </form>
                    @empty
                        <div class="px-4 py-6 text-center text-xs text-gray-500">
                            No customer order notifications yet.
                        </div>
                    @endforelse
                </div>

                <a href="{{ route('admin.notifications.index') }}" class="block border-t border-gray-100 bg-gray-50 px-4 py-2.5 text-center text-xs font-bold text-admin hover:bg-gray-100">
                    View All Order Notifications
                </a>
            </div>
        </div>

        <div class="hidden sm:flex sm:items-center sm:gap-2">
            <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-blue-100 text-xs font-bold text-admin">
                {{ strtoupper(substr(auth()->user()->name ?? 'A', 0, 1)) }}
            </span>
            <div class="text-xs">
                <p class="font-semibold text-gray-900">{{ auth()->user()->name ?? 'Admin' }}</p>
                <p class="text-gray-500">Administrator</p>
            </div>
        </div>

        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-red-50 hover:border-red-200 hover:text-red-600 transition">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                </svg>
                <span>Logout</span>
            </button>
        </form>
    </div>
</header>

