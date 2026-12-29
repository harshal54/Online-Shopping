@extends('admin.layouts.app')

@section('title', 'Order Notifications')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-xl font-bold text-gray-900">Customer Order Notifications</h2>
            <p class="mt-0.5 text-sm text-gray-500">Real-time alerts whenever a customer places an order and which items they ordered.</p>
        </div>

        @if(auth()->user()->unreadNotifications->count() > 0)
            <form action="{{ route('admin.notifications.read-all') }}" method="POST">
                @csrf
                <button type="submit" class="inline-flex items-center gap-2 rounded-lg border border-gray-200 bg-white px-4 py-2 text-xs font-bold text-gray-700 shadow-2xs transition hover:bg-gray-50">
                    <svg class="h-4 w-4 text-admin" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                    <span>Mark All as Read ({{ auth()->user()->unreadNotifications->count() }})</span>
                </button>
            </form>
        @endif
    </div>

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-2xs">
        @if($notifications->isEmpty())
            <div class="p-12 text-center">
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                    </svg>
                </div>
                <h3 class="mt-3 text-sm font-bold text-gray-900">No Order Notifications Yet</h3>
                <p class="mt-1 text-xs text-gray-500">New customer order notifications will appear here automatically.</p>
            </div>
        @else
            <div class="divide-y divide-gray-100">
                @foreach($notifications as $notification)
                    @php
                        $data = $notification->data;
                        $isUnread = is_null($notification->read_at);
                    @endphp
                    <div class="flex flex-col gap-4 p-5 transition sm:flex-row sm:items-center sm:justify-between {{ $isUnread ? 'bg-blue-50/50' : 'bg-white hover:bg-gray-50/60' }}">
                        <div class="flex items-start gap-3.5">
                            <span class="mt-0.5 inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full {{ $isUnread ? 'bg-admin text-white' : 'bg-slate-100 text-slate-500' }}">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                                </svg>
                            </span>
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-sm font-bold text-gray-900">{{ $data['customer_name'] ?? 'Customer' }}</span>
                                    <span class="text-xs text-gray-500">placed order</span>
                                    <span class="rounded bg-slate-100 px-2 py-0.5 text-xs font-extrabold text-gray-900">#{{ $data['order_number'] ?? '' }}</span>
                                    <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold uppercase {{ ($data['payment_method'] ?? '') === 'cod' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">
                                        {{ strtoupper($data['payment_method'] ?? 'ONLINE') }}
                                    </span>
                                    @if($isUnread)
                                        <span class="inline-flex items-center rounded-full bg-blue-100 px-2 py-0.5 text-[10px] font-extrabold uppercase text-admin">New</span>
                                    @endif
                                </div>

                                <p class="text-sm font-medium text-gray-800">
                                    Ordered Items: <span class="font-bold text-gray-900">{{ $data['items_summary'] ?? 'Order items' }}</span>
                                </p>

                                <div class="flex flex-wrap items-center gap-3 text-xs text-gray-500">
                                    <span>Total: <strong class="text-gray-900">₹{{ number_format((float) ($data['total_amount'] ?? 0), 2) }}</strong></span>
                                    <span>•</span>
                                    <span>Delivery Charge: <strong class="text-gray-900">₹{{ number_format((float) ($data['shipping_amount'] ?? 0), 2) }}</strong></span>
                                    @if(!empty($data['customer_phone']))
                                        <span>•</span>
                                        <span>Phone: {{ $data['customer_phone'] }}</span>
                                    @endif
                                    <span>•</span>
                                    <span>{{ $notification->created_at->diffForHumans() }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 self-end sm:self-center">
                            <form action="{{ route('admin.notifications.read', $notification->id) }}" method="POST">
                                @csrf
                                <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-admin px-3.5 py-2 text-xs font-bold text-white shadow-2xs transition hover:bg-blue-700">
                                    <span>View Order</span>
                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                    </svg>
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>

            @if($notifications->hasPages())
                <div class="border-t border-gray-100 px-5 py-4">
                    {{ $notifications->links() }}
                </div>
            @endif
        @endif
    </div>
</div>
@endsection

