@extends('admin.layouts.app')

@section('title', 'Delivery Charges & COD Settings')

@section('content')
<div class="mx-auto max-w-3xl space-y-6">
    <!-- Header -->
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-xl font-bold text-gray-900">Delivery Charges & Cash on Delivery</h2>
            <p class="mt-0.5 text-sm text-gray-500">Configure storewide shipping fees, free delivery thresholds, and Cash on Delivery (COD) options.</p>
        </div>
    </div>

    <form action="{{ route('admin.settings.delivery.update') }}" method="POST" class="space-y-6">
        @csrf
        @method('PUT')

        <!-- Shipping & Delivery Charge Card -->
        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-2xs">
            <h3 class="text-base font-bold text-gray-900 border-b border-gray-100 pb-3">Standard Delivery Charges</h3>

            <div class="mt-5 grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div>
                    <label for="delivery_charge" class="block text-xs font-bold uppercase tracking-wider text-gray-700">
                        Standard Delivery Charge (₹) <span class="text-red-500">*</span>
                    </label>
                    <input type="number" step="0.01" min="0" id="delivery_charge" name="delivery_charge"
                           value="{{ old('delivery_charge', $deliveryConfig['delivery_charge']) }}" required
                           class="mt-1.5 w-full rounded-lg border border-gray-300 px-3.5 py-2.5 text-sm font-semibold text-gray-900 focus:border-admin focus:outline-none">
                    <p class="mt-1 text-xs text-gray-500">Charged on orders below the free delivery threshold (set 0 for always free shipping).</p>
                    @error('delivery_charge')
                        <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="free_shipping_threshold" class="block text-xs font-bold uppercase tracking-wider text-gray-700">
                        Free Delivery Minimum Order (₹) <span class="text-red-500">*</span>
                    </label>
                    <input type="number" step="0.01" min="0" id="free_shipping_threshold" name="free_shipping_threshold"
                           value="{{ old('free_shipping_threshold', $deliveryConfig['free_shipping_threshold']) }}" required
                           class="mt-1.5 w-full rounded-lg border border-gray-300 px-3.5 py-2.5 text-sm font-semibold text-gray-900 focus:border-admin focus:outline-none">
                    <p class="mt-1 text-xs text-gray-500">Orders equal to or above this subtotal get FREE shipping (set 0 to disable free threshold).</p>
                    @error('free_shipping_threshold')
                        <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        <!-- Cash on Delivery (COD) Settings Card -->
        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-2xs">
            <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                <div>
                    <h3 class="text-base font-bold text-gray-900">Cash on Delivery (COD)</h3>
                    <p class="text-xs text-gray-500">Allow customers to pay in cash upon doorstep delivery.</p>
                </div>
                <label class="inline-flex cursor-pointer items-center gap-2">
                    <input type="checkbox" name="cod_enabled" value="1"
                           {{ old('cod_enabled', $deliveryConfig['cod_enabled']) ? 'checked' : '' }}
                           class="h-4 w-4 rounded border-gray-300 text-admin focus:ring-admin">
                    <span class="text-sm font-semibold text-gray-800">Enable COD</span>
                </label>
            </div>

            <div class="mt-5 max-w-sm">
                <label for="cod_charge" class="block text-xs font-bold uppercase tracking-wider text-gray-700">
                    Extra COD Handling Fee (₹) <span class="text-red-500">*</span>
                </label>
                <input type="number" step="0.01" min="0" id="cod_charge" name="cod_charge"
                       value="{{ old('cod_charge', $deliveryConfig['cod_charge']) }}" required
                       class="mt-1.5 w-full rounded-lg border border-gray-300 px-3.5 py-2.5 text-sm font-semibold text-gray-900 focus:border-admin focus:outline-none">
                <p class="mt-1 text-xs text-gray-500">Additional fee added to shipping when the customer selects Cash on Delivery (set 0 for no extra fee).</p>
                @error('cod_charge')
                    <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <!-- Admin Order Email Notification Settings Card -->
        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-2xs">
            <div class="border-b border-gray-100 pb-3">
                <h3 class="text-base font-bold text-gray-900">Admin Order Email Notification</h3>
                <p class="text-xs text-gray-500">Whenever any customer places an order, an email with full customer & item details is sent to all Admin users and to this email address.</p>
            </div>

            <div class="mt-5 max-w-md">
                <label for="admin_order_email" class="block text-xs font-bold uppercase tracking-wider text-gray-700">
                    Admin Order Notification Email
                </label>
                <input type="email" id="admin_order_email" name="admin_order_email"
                       value="{{ old('admin_order_email', $deliveryConfig['admin_order_email'] ?? config('mail.from.address')) }}"
                       placeholder="admin@example.com"
                       class="mt-1.5 w-full rounded-lg border border-gray-300 px-3.5 py-2.5 text-sm font-semibold text-gray-900 focus:border-admin focus:outline-none">
                <p class="mt-1 text-xs text-gray-500">Receives instant email alerts whenever an order is placed.</p>
                @error('admin_order_email')
                    <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="flex items-center justify-end gap-3">
            <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-admin px-5 py-2.5 text-sm font-bold text-white shadow-xs transition hover:bg-blue-700">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
                <span>Save Delivery Settings</span>
            </button>
        </div>
    </form>
</div>
@endsection

