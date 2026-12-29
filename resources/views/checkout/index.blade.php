@extends('layouts.app')

@section('meta_title', 'Secure Checkout | ShoeStore')

@section('content')
<div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
    <!-- Breadcrumbs -->
    <nav class="mb-6 flex items-center gap-2 text-xs font-medium text-gray-500">
        <a href="{{ route('home') }}" class="hover:text-primary">Home</a>
        <span>/</span>
        <a href="{{ route('cart.index') }}" class="hover:text-primary">Shopping Cart</a>
        <span>/</span>
        <span class="font-semibold text-gray-900">Checkout</span>
    </nav>

    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div>
            <h1 class="text-2xl font-extrabold text-gray-900">Checkout</h1>
            <p class="text-sm text-gray-500">Complete your shipping details and choose your preferred payment method.</p>
        </div>
        <div class="flex items-center gap-2 text-xs font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-full px-3.5 py-1.5 w-fit">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
            </svg>
            <span>100% Secure Checkout</span>
        </div>
    </div>

    <form action="{{ route('checkout.store') }}" method="POST" id="checkout-form" novalidate>
        @csrf

        <div class="grid grid-cols-1 gap-8 lg:grid-cols-12">
            <!-- Left Column: Shipping Address & Payment Method -->
            <div class="space-y-6 lg:col-span-7 xl:col-span-8">

                <!-- Saved Addresses Section -->
                @if ($addresses->isNotEmpty())
                    <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-2xs">
                        <div class="flex items-center justify-between mb-4">
                            <h2 class="text-base font-extrabold text-gray-900">Saved Delivery Addresses</h2>
                            <button
                                type="button"
                                id="clear-saved-address-btn"
                                class="text-xs font-semibold text-primary hover:underline"
                            >
                                + Enter New Address
                            </button>
                        </div>

                        <input type="hidden" name="address_id" id="selected-address-id" value="{{ old('address_id', $defaultAddress?->id) }}">

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            @foreach ($addresses as $addr)
                                @php
                                    $isSelected = (int) old('address_id', $defaultAddress?->id) === (int) $addr->id;
                                @endphp
                                <div
                                    data-address-card
                                    data-id="{{ $addr->id }}"
                                    data-name="{{ $addr->full_name }}"
                                    data-phone="{{ $addr->phone }}"
                                    data-address="{{ $addr->address }}"
                                    data-city="{{ $addr->city }}"
                                    data-state="{{ $addr->state }}"
                                    data-pincode="{{ $addr->pincode }}"
                                    data-country="{{ $addr->country ?: 'India' }}"
                                    class="cursor-pointer rounded-xl border p-4 transition {{ $isSelected ? 'border-primary bg-red-50/30 ring-2 ring-primary/20' : 'border-gray-200 hover:border-gray-300 bg-gray-50/40' }}"
                                >
                                    <div class="flex items-center justify-between">
                                        <span class="text-sm font-bold text-gray-900">{{ $addr->full_name }}</span>
                                        @if ($addr->is_default)
                                            <span class="rounded bg-gray-900 px-2 py-0.5 text-[10px] font-bold uppercase text-white">Default</span>
                                        @endif
                                    </div>
                                    <p class="mt-1 text-xs font-medium text-gray-600">{{ $addr->phone }}</p>
                                    <p class="mt-1.5 text-xs text-gray-500 line-clamp-2">
                                        {{ $addr->address }}, {{ $addr->city }}, {{ $addr->state }} - {{ $addr->pincode }}
                                    </p>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <!-- Shipping Address Form (Matching Checkout Page Mockup) -->
                <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-2xs">
                    <h2 class="text-lg font-extrabold text-gray-900 border-b border-gray-100 pb-3">
                        Shipping Address
                    </h2>

                    <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <!-- Full Name -->
                        <div>
                            <label for="shipping_name" class="block text-xs font-bold uppercase tracking-wider text-gray-700">
                                Full Name <span class="text-red-500">*</span>
                            </label>
                            <input
                                type="text"
                                id="shipping_name"
                                name="shipping_name"
                                value="{{ old('shipping_name', $defaultAddress?->full_name ?? $user->name) }}"
                                placeholder="Rahul Sharma"
                                class="mt-1.5 w-full rounded-xl border {{ $errors->has('shipping_name') ? 'border-red-500 bg-red-50/10' : 'border-gray-300' }} px-3.5 py-2.5 text-sm text-gray-900 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                            >
                            @error('shipping_name')
                                <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Phone Number -->
                        <div>
                            <label for="shipping_phone" class="block text-xs font-bold uppercase tracking-wider text-gray-700">
                                Phone Number <span class="text-red-500">*</span>
                            </label>
                            <input
                                type="text"
                                id="shipping_phone"
                                name="shipping_phone"
                                value="{{ old('shipping_phone', $defaultAddress?->phone ?? $user->phone) }}"
                                placeholder="+91 98765 43210"
                                class="mt-1.5 w-full rounded-xl border {{ $errors->has('shipping_phone') ? 'border-red-500 bg-red-50/10' : 'border-gray-300' }} px-3.5 py-2.5 text-sm text-gray-900 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                            >
                            @error('shipping_phone')
                                <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Email Address -->
                        <div class="sm:col-span-2">
                            <label for="shipping_email" class="block text-xs font-bold uppercase tracking-wider text-gray-700">
                                Email Address (For Order Updates)
                            </label>
                            <input
                                type="email"
                                id="shipping_email"
                                name="shipping_email"
                                value="{{ old('shipping_email', $user->email) }}"
                                placeholder="customer@example.com"
                                class="mt-1.5 w-full rounded-xl border {{ $errors->has('shipping_email') ? 'border-red-500 bg-red-50/10' : 'border-gray-300' }} px-3.5 py-2.5 text-sm text-gray-900 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                            >
                            @error('shipping_email')
                                <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Street Address -->
                        <div class="sm:col-span-2">
                            <label for="shipping_address" class="block text-xs font-bold uppercase tracking-wider text-gray-700">
                                Full Address (House No, Building, Street, Area) <span class="text-red-500">*</span>
                            </label>
                            <textarea
                                id="shipping_address"
                                name="shipping_address"
                                rows="2"
                                placeholder="Flat 402, Sunshine Residency, MG Road"
                                class="mt-1.5 w-full rounded-xl border {{ $errors->has('shipping_address') ? 'border-red-500 bg-red-50/10' : 'border-gray-300' }} px-3.5 py-2.5 text-sm text-gray-900 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                            >{{ old('shipping_address', $defaultAddress?->address) }}</textarea>
                            @error('shipping_address')
                                <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- City -->
                        <div>
                            <label for="shipping_city" class="block text-xs font-bold uppercase tracking-wider text-gray-700">
                                City <span class="text-red-500">*</span>
                            </label>
                            <input
                                type="text"
                                id="shipping_city"
                                name="shipping_city"
                                value="{{ old('shipping_city', $defaultAddress?->city) }}"
                                placeholder="Mumbai"
                                class="mt-1.5 w-full rounded-xl border {{ $errors->has('shipping_city') ? 'border-red-500 bg-red-50/10' : 'border-gray-300' }} px-3.5 py-2.5 text-sm text-gray-900 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                            >
                            @error('shipping_city')
                                <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- State -->
                        <div>
                            <label for="shipping_state" class="block text-xs font-bold uppercase tracking-wider text-gray-700">
                                State <span class="text-red-500">*</span>
                            </label>
                            <input
                                type="text"
                                id="shipping_state"
                                name="shipping_state"
                                value="{{ old('shipping_state', $defaultAddress?->state) }}"
                                placeholder="Maharashtra"
                                class="mt-1.5 w-full rounded-xl border {{ $errors->has('shipping_state') ? 'border-red-500 bg-red-50/10' : 'border-gray-300' }} px-3.5 py-2.5 text-sm text-gray-900 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                            >
                            @error('shipping_state')
                                <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Postal Code / PIN Code -->
                        <div>
                            <label for="shipping_pincode" class="block text-xs font-bold uppercase tracking-wider text-gray-700">
                                Postal / PIN Code <span class="text-red-500">*</span>
                            </label>
                            <input
                                type="text"
                                id="shipping_pincode"
                                name="shipping_pincode"
                                value="{{ old('shipping_pincode', $defaultAddress?->pincode) }}"
                                placeholder="400001"
                                class="mt-1.5 w-full rounded-xl border {{ $errors->has('shipping_pincode') ? 'border-red-500 bg-red-50/10' : 'border-gray-300' }} px-3.5 py-2.5 text-sm text-gray-900 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                            >
                            @error('shipping_pincode')
                                <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Country -->
                        <div>
                            <label for="shipping_country" class="block text-xs font-bold uppercase tracking-wider text-gray-700">
                                Country
                            </label>
                            <input
                                type="text"
                                id="shipping_country"
                                name="shipping_country"
                                value="{{ old('shipping_country', $defaultAddress?->country ?? 'India') }}"
                                class="mt-1.5 w-full rounded-xl border border-gray-300 bg-gray-50 px-3.5 py-2.5 text-sm text-gray-900 focus:border-primary focus:bg-white focus:outline-none"
                            >
                        </div>
                    </div>

                    <div class="mt-4 pt-3 border-t border-gray-100">
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input
                                type="checkbox"
                                name="save_address"
                                value="1"
                                {{ old('save_address', $addresses->isEmpty()) ? 'checked' : '' }}
                                class="h-4 w-4 rounded border-gray-300 text-primary focus:ring-primary"
                            >
                            <span class="text-xs font-medium text-gray-700">Save this address to my address book for faster future checkout</span>
                        </label>
                    </div>
                </div>

                <!-- Payment Options Section (Matching Checkout Page Mockup) -->
                <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-2xs">
                    <h2 class="text-lg font-extrabold text-gray-900 border-b border-gray-100 pb-3">
                        Payment Method
                    </h2>

                    <div class="mt-4 space-y-3">
                        <!-- Option 1: Online Payment via Razorpay -->
                        <label
                            data-payment-card="razorpay"
                            class="flex cursor-pointer items-start justify-between gap-4 rounded-xl border border-primary bg-red-50/20 p-4 transition"
                        >
                            <div class="flex items-start gap-3">
                                <input
                                    type="radio"
                                    name="payment_method"
                                    value="razorpay"
                                    {{ old('payment_method', 'razorpay') === 'razorpay' ? 'checked' : '' }}
                                    class="mt-1 h-4 w-4 border-gray-300 text-primary focus:ring-primary"
                                >
                                <div>
                                    <span class="block text-sm font-bold text-gray-900">
                                        Pay Online (Razorpay — UPI, Debit/Credit Card, NetBanking)
                                    </span>
                                    <span class="mt-0.5 block text-xs text-gray-500">
                                        Instant confirmation via Google Pay, PhonePe, Paytm, VISA, MasterCard, or RuPay.
                                    </span>
                                    <div class="mt-2.5 flex flex-wrap items-center gap-1.5 text-[11px] font-bold text-gray-600">
                                        <span class="rounded border border-gray-200 bg-white px-2 py-0.5">UPI</span>
                                        <span class="rounded border border-gray-200 bg-white px-2 py-0.5">VISA</span>
                                        <span class="rounded border border-gray-200 bg-white px-2 py-0.5">MasterCard</span>
                                        <span class="rounded border border-gray-200 bg-white px-2 py-0.5">RuPay</span>
                                        <span class="rounded border border-gray-200 bg-white px-2 py-0.5">NetBanking</span>
                                    </div>
                                </div>
                            </div>
                            <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[10px] font-bold uppercase text-emerald-800">
                                Recommended
                            </span>
                        </label>

                        <!-- Option 2: Cash on Delivery (COD) -->
                        @php
                            $deliveryConfig = $cart['delivery_config'] ?? \App\Models\Setting::deliveryConfig();
                            $codEnabled = $deliveryConfig['cod_enabled'] ?? true;
                            $codCharge = (float) ($deliveryConfig['cod_charge'] ?? 0);
                        @endphp
                        <label
                            data-payment-card="cod"
                            class="flex {{ $codEnabled ? 'cursor-pointer hover:border-gray-300' : 'cursor-not-allowed opacity-60 bg-gray-50' }} items-start justify-between gap-4 rounded-xl border {{ old('payment_method') === 'cod' ? 'border-primary bg-red-50/20' : 'border-gray-200' }} p-4 transition"
                        >
                            <div class="flex items-start gap-3">
                                <input
                                    type="radio"
                                    name="payment_method"
                                    value="cod"
                                    {{ old('payment_method') === 'cod' && $codEnabled ? 'checked' : '' }}
                                    {{ ! $codEnabled ? 'disabled' : '' }}
                                    class="mt-1 h-4 w-4 border-gray-300 text-primary focus:ring-primary"
                                >
                                <div>
                                    <span class="block text-sm font-bold text-gray-900">
                                        Cash on Delivery (COD)
                                    </span>
                                    <span class="mt-0.5 block text-xs text-gray-500">
                                        Pay in cash or UPI at the time of doorstep delivery.
                                        @if ($codCharge > 0)
                                            <span class="font-semibold text-gray-700">(+₹{{ number_format($codCharge, 0) }} COD fee)</span>
                                        @endif
                                    </span>
                                </div>
                            </div>
                            @if ($codEnabled)
                                <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[10px] font-bold uppercase text-amber-800">
                                    Pay on Delivery
                                </span>
                            @else
                                <span class="rounded-full bg-gray-200 px-2.5 py-0.5 text-[10px] font-bold uppercase text-gray-600">
                                    Unavailable
                                </span>
                            @endif
                        </label>
                    </div>
                    @error('payment_method')
                        <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Right Column: Order Summary -->
            <div class="lg:col-span-5 xl:col-span-4">
                <div class="sticky top-24 rounded-2xl border border-gray-200 bg-white p-6 shadow-2xs">
                    <h2 class="text-lg font-extrabold text-gray-900 border-b border-gray-100 pb-3">
                        Order Summary ({{ $cart['count'] }} {{ Str::plural('item', $cart['count']) }})
                    </h2>

                    <!-- Cart Line Items -->
                    <div class="mt-4 max-h-80 space-y-3.5 overflow-y-auto pr-1 divide-y divide-gray-100">
                        @foreach ($cart['items'] as $item)
                            <div class="flex items-center gap-3 pt-3 first:pt-0">
                                <img
                                    src="{{ $item['image_url'] }}"
                                    alt="{{ $item['name'] }}"
                                    class="h-14 w-16 shrink-0 rounded-lg border border-gray-100 bg-gray-50 object-cover"
                                >
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-xs font-bold text-gray-900">{{ $item['name'] }}</p>
                                    <p class="mt-0.5 text-[11px] text-gray-500">
                                        Size: <span class="font-semibold text-gray-700">{{ $item['size'] }}</span>
                                        &bull; Qty: <span class="font-semibold text-gray-700">{{ $item['quantity'] }}</span>
                                    </p>
                                </div>
                                <div class="text-right">
                                    <p class="text-xs font-extrabold text-gray-900">₹{{ number_format($item['subtotal'], 0) }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <!-- Price Breakdown -->
                    <div class="mt-5 space-y-2.5 border-t border-gray-100 pt-4 text-sm">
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
                                <span>Delivery Charge</span>
                                @if (($deliveryConfig['free_shipping_threshold'] ?? 0) > 0)
                                    <p class="text-[11px] text-gray-400">Free above ₹{{ number_format($deliveryConfig['free_shipping_threshold'], 0) }}</p>
                                @endif
                            </div>
                            <span class="font-semibold text-gray-900" id="checkout-shipping-display">
                                @if ($cart['shipping'] <= 0)
                                    <span class="text-emerald-600">FREE</span>
                                @else
                                    ₹{{ number_format($cart['shipping'], 0) }}
                                @endif
                            </span>
                        </div>

                        <div id="cod-fee-row" class="hidden justify-between text-gray-600">
                            <span>COD Handling Charge</span>
                            <span class="font-semibold text-gray-900">₹{{ number_format($codCharge, 0) }}</span>
                        </div>

                        <div class="flex justify-between border-t border-gray-100 pt-3 text-lg font-extrabold text-gray-900">
                            <span>Total Payable</span>
                            <span class="text-primary" id="checkout-total-display">₹{{ number_format($cart['total'], 0) }}</span>
                        </div>
                    </div>

                    <button
                        type="submit"
                        id="place-order-submit-btn"
                        class="mt-6 flex w-full items-center justify-center gap-2 rounded-xl bg-primary px-6 py-3.5 text-sm font-bold text-white shadow-md hover:bg-red-700 transition"
                    >
                        <span id="place-order-btn-label">Place Order &amp; Pay ₹{{ number_format($cart['total'], 0) }}</span>
                    </button>

                    <div class="mt-4 text-center">
                        <a href="{{ route('cart.index') }}" class="text-xs font-semibold text-gray-500 hover:text-primary">
                            &larr; Return to Shopping Cart
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Saved Address Selection
    const addressCards = document.querySelectorAll('[data-address-card]');
    const selectedAddressIdInput = document.getElementById('selected-address-id');
    const clearBtn = document.getElementById('clear-saved-address-btn');

    const fields = {
        name: document.getElementById('shipping_name'),
        phone: document.getElementById('shipping_phone'),
        address: document.getElementById('shipping_address'),
        city: document.getElementById('shipping_city'),
        state: document.getElementById('shipping_state'),
        pincode: document.getElementById('shipping_pincode'),
        country: document.getElementById('shipping_country'),
    };

    addressCards.forEach(function (card) {
        card.addEventListener('click', function () {
            addressCards.forEach(function (c) {
                c.classList.remove('border-primary', 'bg-red-50/30', 'ring-2', 'ring-primary/20');
                c.classList.add('border-gray-200', 'bg-gray-50/40');
            });

            card.classList.remove('border-gray-200', 'bg-gray-50/40');
            card.classList.add('border-primary', 'bg-red-50/30', 'ring-2', 'ring-primary/20');

            if (selectedAddressIdInput) {
                selectedAddressIdInput.value = card.getAttribute('data-id') || '';
            }
            if (fields.name) fields.name.value = card.getAttribute('data-name') || '';
            if (fields.phone) fields.phone.value = card.getAttribute('data-phone') || '';
            if (fields.address) fields.address.value = card.getAttribute('data-address') || '';
            if (fields.city) fields.city.value = card.getAttribute('data-city') || '';
            if (fields.state) fields.state.value = card.getAttribute('data-state') || '';
            if (fields.pincode) fields.pincode.value = card.getAttribute('data-pincode') || '';
            if (fields.country) fields.country.value = card.getAttribute('data-country') || 'India';
        });
    });

    if (clearBtn) {
        clearBtn.addEventListener('click', function () {
            addressCards.forEach(function (c) {
                c.classList.remove('border-primary', 'bg-red-50/30', 'ring-2', 'ring-primary/20');
                c.classList.add('border-gray-200', 'bg-gray-50/40');
            });
            if (selectedAddressIdInput) selectedAddressIdInput.value = '';
            if (fields.address) {
                fields.address.value = '';
                fields.address.focus();
            }
            if (fields.city) fields.city.value = '';
            if (fields.state) fields.state.value = '';
            if (fields.pincode) fields.pincode.value = '';
        });
    }

    // Payment Method Radio Card Highlight & Dynamic Total Update
    const paymentRadios = document.querySelectorAll('input[name="payment_method"]');
    const paymentCards = document.querySelectorAll('[data-payment-card]');
    const baseTotal = {{ (float) $cart['total'] }};
    const codCharge = {{ (float) ($deliveryConfig['cod_charge'] ?? 0) }};
    const codFeeRow = document.getElementById('cod-fee-row');
    const totalDisplay = document.getElementById('checkout-total-display');
    const btnLabel = document.getElementById('place-order-btn-label');

    function formatInr(amount) {
        return '₹' + Math.round(amount).toLocaleString('en-IN');
    }

    function updatePaymentUI(selectedMethod) {
        paymentCards.forEach(function (card) {
            if (card.getAttribute('data-payment-card') === selectedMethod) {
                card.classList.add('border-primary', 'bg-red-50/20');
                card.classList.remove('border-gray-200');
            } else {
                card.classList.remove('border-primary', 'bg-red-50/20');
                card.classList.add('border-gray-200');
            }
        });

        const isCod = selectedMethod === 'cod';
        const effectiveTotal = isCod ? (baseTotal + codCharge) : baseTotal;

        if (codFeeRow) {
            if (isCod && codCharge > 0) {
                codFeeRow.classList.remove('hidden');
                codFeeRow.classList.add('flex');
            } else {
                codFeeRow.classList.add('hidden');
                codFeeRow.classList.remove('flex');
            }
        }

        if (totalDisplay) {
            totalDisplay.textContent = formatInr(effectiveTotal);
        }

        if (btnLabel) {
            btnLabel.textContent = isCod
                ? 'Place Order (Cash on Delivery) — ' + formatInr(effectiveTotal)
                : 'Place Order & Pay ' + formatInr(effectiveTotal);
        }
    }

    paymentRadios.forEach(function (radio) {
        if (radio.checked) {
            updatePaymentUI(radio.value);
        }
        radio.addEventListener('change', function () {
            updatePaymentUI(radio.value);
        });
    });
});
</script>
@endpush

