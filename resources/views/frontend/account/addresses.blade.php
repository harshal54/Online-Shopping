@extends('layouts.app')

@section('meta_title', 'Saved Delivery Addresses | ShoeStore')

@section('content')
<div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
    <!-- Breadcrumbs -->
    <nav class="mb-6 flex items-center gap-2 text-xs font-medium text-gray-500">
        <a href="{{ route('home') }}" class="hover:text-primary">Home</a>
        <span>/</span>
        <a href="{{ route('account.index') }}" class="hover:text-primary">My Account</a>
        <span>/</span>
        <span class="font-semibold text-gray-900">Saved Addresses</span>
    </nav>

    <div class="flex flex-col gap-8 lg:flex-row">
        <x-account-sidebar />

        <div class="min-w-0 flex-1 space-y-6">
            <!-- Saved Addresses Grid -->
            <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-2xs">
                <div class="flex items-center justify-between border-b border-gray-100 pb-4">
                    <div>
                        <h1 class="text-xl font-extrabold text-gray-900">Saved Delivery Addresses</h1>
                        <p class="mt-0.5 text-xs text-gray-500">Manage your shipping addresses for one-click checkout.</p>
                    </div>
                </div>

                @if ($addresses->isEmpty())
                    <p class="py-8 text-center text-sm text-gray-500">You don't have any saved addresses yet. Add your first address below.</p>
                @else
                    <div class="mt-5 grid grid-cols-1 gap-4 md:grid-cols-2">
                        @foreach ($addresses as $addr)
                            <div class="flex flex-col justify-between rounded-xl border p-5 {{ $addr->is_default ? 'border-primary bg-red-50/20' : 'border-gray-200 bg-white' }}">
                                <div>
                                    <div class="flex items-center justify-between gap-2">
                                        <h3 class="text-sm font-extrabold text-gray-900">{{ $addr->full_name }}</h3>
                                        @if ($addr->is_default)
                                            <span class="rounded bg-primary px-2 py-0.5 text-[10px] font-bold uppercase text-white">Default</span>
                                        @endif
                                    </div>
                                    <p class="mt-1 text-xs font-medium text-gray-600">{{ $addr->phone }}</p>
                                    <p class="mt-2 text-xs leading-relaxed text-gray-600">
                                        {{ $addr->address }}<br>
                                        {{ $addr->city }}, {{ $addr->state }} - {{ $addr->pincode }}<br>
                                        {{ $addr->country }}
                                    </p>
                                </div>

                                <div class="mt-4 flex flex-wrap items-center gap-3 border-t border-gray-100 pt-3 text-xs font-bold">
                                    @if (! $addr->is_default)
                                        <form action="{{ route('account.addresses.default', $addr) }}" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="text-primary hover:underline">Set as Default</button>
                                        </form>
                                    @endif

                                    <form
                                        action="{{ route('account.addresses.destroy', $addr) }}"
                                        method="POST"
                                        onsubmit="return confirm('Delete this saved address?');"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:underline">Delete</button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Add New Address Form Card -->
            <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-2xs">
                <h2 class="text-lg font-extrabold text-gray-900 border-b border-gray-100 pb-3">
                    Add New Delivery Address
                </h2>

                <form action="{{ route('account.addresses.store') }}" method="POST" novalidate class="mt-5 space-y-4">
                    @csrf

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="full_name" class="block text-xs font-bold uppercase tracking-wider text-gray-700">
                                Recipient Full Name <span class="text-red-500">*</span>
                            </label>
                            <input
                                type="text"
                                id="full_name"
                                name="full_name"
                                value="{{ old('full_name', $user->name) }}"
                                class="mt-1.5 w-full rounded-xl border {{ $errors->has('full_name') ? 'border-red-500 bg-red-50/10' : 'border-gray-300' }} px-3.5 py-2.5 text-sm text-gray-900 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                            >
                            @error('full_name')
                                <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="phone" class="block text-xs font-bold uppercase tracking-wider text-gray-700">
                                Phone Number <span class="text-red-500">*</span>
                            </label>
                            <input
                                type="text"
                                id="phone"
                                name="phone"
                                value="{{ old('phone', $user->phone) }}"
                                class="mt-1.5 w-full rounded-xl border {{ $errors->has('phone') ? 'border-red-500 bg-red-50/10' : 'border-gray-300' }} px-3.5 py-2.5 text-sm text-gray-900 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                            >
                            @error('phone')
                                <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="sm:col-span-2">
                            <label for="address" class="block text-xs font-bold uppercase tracking-wider text-gray-700">
                                Street Address &amp; Landmark <span class="text-red-500">*</span>
                            </label>
                            <textarea
                                id="address"
                                name="address"
                                rows="2"
                                class="mt-1.5 w-full rounded-xl border {{ $errors->has('address') ? 'border-red-500 bg-red-50/10' : 'border-gray-300' }} px-3.5 py-2.5 text-sm text-gray-900 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                            >{{ old('address') }}</textarea>
                            @error('address')
                                <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="city" class="block text-xs font-bold uppercase tracking-wider text-gray-700">
                                City <span class="text-red-500">*</span>
                            </label>
                            <input
                                type="text"
                                id="city"
                                name="city"
                                value="{{ old('city') }}"
                                class="mt-1.5 w-full rounded-xl border {{ $errors->has('city') ? 'border-red-500 bg-red-50/10' : 'border-gray-300' }} px-3.5 py-2.5 text-sm text-gray-900 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                            >
                            @error('city')
                                <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="state" class="block text-xs font-bold uppercase tracking-wider text-gray-700">
                                State <span class="text-red-500">*</span>
                            </label>
                            <input
                                type="text"
                                id="state"
                                name="state"
                                value="{{ old('state') }}"
                                class="mt-1.5 w-full rounded-xl border {{ $errors->has('state') ? 'border-red-500 bg-red-50/10' : 'border-gray-300' }} px-3.5 py-2.5 text-sm text-gray-900 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                            >
                            @error('state')
                                <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="pincode" class="block text-xs font-bold uppercase tracking-wider text-gray-700">
                                Postal / PIN Code <span class="text-red-500">*</span>
                            </label>
                            <input
                                type="text"
                                id="pincode"
                                name="pincode"
                                value="{{ old('pincode') }}"
                                class="mt-1.5 w-full rounded-xl border {{ $errors->has('pincode') ? 'border-red-500 bg-red-50/10' : 'border-gray-300' }} px-3.5 py-2.5 text-sm text-gray-900 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                            >
                            @error('pincode')
                                <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="country" class="block text-xs font-bold uppercase tracking-wider text-gray-700">
                                Country
                            </label>
                            <input
                                type="text"
                                id="country"
                                name="country"
                                value="{{ old('country', 'India') }}"
                                class="mt-1.5 w-full rounded-xl border border-gray-300 px-3.5 py-2.5 text-sm text-gray-900 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                            >
                        </div>
                    </div>

                    <div>
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input
                                type="checkbox"
                                name="is_default"
                                value="1"
                                class="h-4 w-4 rounded border-gray-300 text-primary focus:ring-primary"
                            >
                            <span class="text-xs font-medium text-gray-700">Set as my default delivery address</span>
                        </label>
                    </div>

                    <div class="pt-2">
                        <button
                            type="submit"
                            class="rounded-xl bg-primary px-6 py-2.5 text-sm font-bold text-white shadow-2xs hover:bg-red-700 transition"
                        >
                            Save Address
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

