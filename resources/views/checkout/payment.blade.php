@extends('layouts.app')

@section('meta_title', 'Complete Payment — Order #' . $order->order_number . ' | ShoeStore')

@section('content')
<div class="mx-auto max-w-3xl px-4 py-10 sm:px-6 lg:px-8">
    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
        <!-- Header Banner -->
        <div class="bg-neutral-900 px-6 py-6 text-white sm:px-8">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <span class="inline-block rounded-full bg-blue-500/20 px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-blue-300">
                        Razorpay Secure Gateway
                    </span>
                    <h1 class="mt-2 text-xl font-extrabold sm:text-2xl">Complete Your Payment</h1>
                    <p class="mt-0.5 text-xs text-gray-300">Order #{{ $order->order_number }}</p>
                </div>
                <div class="text-left sm:text-right">
                    <span class="text-xs uppercase tracking-wider text-gray-400">Amount Payable</span>
                    <p class="text-2xl font-extrabold text-white">₹{{ number_format((float) $order->total_amount, 0) }}</p>
                </div>
            </div>
        </div>

        <div class="p-6 sm:p-8 space-y-6">
            <!-- Order & Delivery Summary -->
            <div class="grid grid-cols-1 gap-4 rounded-xl border border-gray-100 bg-gray-50 p-4 sm:grid-cols-2 text-xs">
                <div>
                    <p class="font-bold uppercase tracking-wider text-gray-400">Delivering To</p>
                    <p class="mt-1 font-bold text-gray-900">{{ $order->shipping_name }}</p>
                    <p class="text-gray-600">{{ $order->shipping_phone }}</p>
                    <p class="mt-0.5 text-gray-600">
                        {{ $order->shipping_address }}, {{ $order->shipping_city }}, {{ $order->shipping_state }} - {{ $order->shipping_pincode }}
                    </p>
                </div>
                <div class="sm:text-right">
                    <p class="font-bold uppercase tracking-wider text-gray-400">Razorpay Order Reference</p>
                    <p class="mt-1 font-mono font-semibold text-gray-800">{{ $razorpayConfig['razorpay_order_id'] }}</p>
                    <p class="mt-2 font-bold uppercase tracking-wider text-gray-400">Payment Status</p>
                    <div class="mt-1">
                        <x-status-badge :status="$order->payment_status" />
                    </div>
                </div>
            </div>

            <!-- Line Items Preview -->
            <div>
                <h2 class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-3">Order Items ({{ $order->items->sum('quantity') }})</h2>
                <div class="divide-y divide-gray-100 rounded-xl border border-gray-200 px-4">
                    @foreach ($order->items as $item)
                        <div class="flex items-center justify-between py-3 text-sm">
                            <div>
                                <p class="font-bold text-gray-900">{{ $item->product_name }}</p>
                                <p class="text-xs text-gray-500">Size: {{ $item->size }} &bull; Qty: {{ $item->quantity }}</p>
                            </div>
                            <span class="font-bold text-gray-900">₹{{ number_format((float) $item->subtotal, 0) }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Hidden Server Verification Form -->
            <form action="{{ route('payment.verify', $order->order_number) }}" method="POST" id="razorpay-verify-form" class="hidden">
                @csrf
                <input type="hidden" name="razorpay_order_id" id="rzp-order-id" value="{{ $razorpayConfig['razorpay_order_id'] }}">
                <input type="hidden" name="razorpay_payment_id" id="rzp-payment-id" value="">
                <input type="hidden" name="razorpay_signature" id="rzp-signature" value="">
            </form>

            <!-- Hidden Payment Failure Form -->
            <form action="{{ route('payment.failed', $order->order_number) }}" method="POST" id="razorpay-failed-form" class="hidden">
                @csrf
                <input type="hidden" name="reason" id="rzp-failure-reason" value="Payment was cancelled or declined.">
            </form>

            <!-- Action Buttons -->
            <div class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-2">
                <button
                    type="button"
                    id="launch-razorpay-btn"
                    class="w-full sm:w-auto flex-1 inline-flex items-center justify-center gap-2 rounded-xl bg-primary px-6 py-4 text-sm font-bold text-white shadow-md hover:bg-red-700 transition"
                >
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                    </svg>
                    <span>Pay Now ₹{{ number_format((float) $order->total_amount, 0) }} via Razorpay</span>
                </button>

                @if (\App\Models\Setting::deliveryConfig()['cod_enabled'])
                    <form action="{{ route('payment.cod', $order->order_number) }}" method="POST" class="w-full sm:w-auto">
                        @csrf
                        <button
                            type="submit"
                            class="w-full rounded-xl border border-emerald-600 bg-emerald-50 px-5 py-4 text-xs font-extrabold text-emerald-800 hover:bg-emerald-100 transition"
                        >
                            Pay via Cash on Delivery (COD)
                        </button>
                    </form>
                @endif

                <button
                    type="button"
                    id="simulate-fail-btn"
                    class="w-full sm:w-auto rounded-xl border border-gray-300 bg-white px-5 py-4 text-xs font-bold text-gray-700 hover:bg-gray-50 transition"
                >
                    Cancel Payment
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Interactive Razorpay Checkout Modal (Used when running with local test placeholder keys) -->
<div
    id="razorpay-sandbox-modal"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-black/60 p-4 backdrop-blur-xs"
>
    <div class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl">
        <div class="flex items-center justify-between bg-[#1e293b] px-5 py-4 text-white">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-primary font-extrabold text-white">
                    S
                </div>
                <div>
                    <h3 class="text-sm font-bold">ShoeStore</h3>
                    <p class="text-[11px] text-gray-300">Razorpay Trusted Business &bull; Order #{{ $order->order_number }}</p>
                </div>
            </div>
            <div class="text-right">
                <p class="text-sm font-extrabold">₹{{ number_format((float) $order->total_amount, 0) }}</p>
            </div>
        </div>

        <div class="p-5 space-y-4">
            <p class="text-xs font-bold uppercase tracking-wider text-gray-500">Select Payment Option</p>

            <div class="space-y-2.5">
                <label class="flex items-center gap-3 rounded-xl border border-blue-600 bg-blue-50/30 p-3 cursor-pointer">
                    <input type="radio" name="sandbox_method" value="upi" checked class="text-blue-600">
                    <div>
                        <p class="text-xs font-bold text-gray-900">UPI (Google Pay, PhonePe, Paytm)</p>
                        <p class="text-[11px] text-gray-500">Instant payment using any UPI app</p>
                    </div>
                </label>

                <label class="flex items-center gap-3 rounded-xl border border-gray-200 p-3 cursor-pointer">
                    <input type="radio" name="sandbox_method" value="card" class="text-blue-600">
                    <div>
                        <p class="text-xs font-bold text-gray-900">Credit / Debit Card</p>
                        <p class="text-[11px] text-gray-500">VISA, MasterCard, RuPay</p>
                    </div>
                </label>

                <label class="flex items-center gap-3 rounded-xl border border-gray-200 p-3 cursor-pointer">
                    <input type="radio" name="sandbox_method" value="netbanking" class="text-blue-600">
                    <div>
                        <p class="text-xs font-bold text-gray-900">NetBanking</p>
                        <p class="text-[11px] text-gray-500">All major Indian banks supported</p>
                    </div>
                </label>
            </div>

            <div class="pt-2 space-y-2.5">
                <button
                    type="button"
                    id="sandbox-approve-btn"
                    class="w-full rounded-xl bg-emerald-600 py-3.5 text-xs font-extrabold uppercase tracking-wider text-white shadow-sm hover:bg-emerald-700 transition"
                >
                    Authorize &amp; Complete Payment (₹{{ number_format((float) $order->total_amount, 0) }})
                </button>

                <button
                    type="button"
                    id="sandbox-decline-btn"
                    class="w-full rounded-xl border border-red-200 bg-red-50 py-2.5 text-xs font-bold text-red-700 hover:bg-red-100 transition"
                >
                    Simulate Payment Failure
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const isTestSimulator = @json($razorpayConfig['is_test_simulator']);
    const verifyForm = document.getElementById('razorpay-verify-form');
    const failedForm = document.getElementById('razorpay-failed-form');
    const orderIdInput = document.getElementById('rzp-order-id');
    const paymentIdInput = document.getElementById('rzp-payment-id');
    const signatureInput = document.getElementById('rzp-signature');
    const failureReasonInput = document.getElementById('rzp-failure-reason');

    const launchBtn = document.getElementById('launch-razorpay-btn');
    const cancelBtn = document.getElementById('simulate-fail-btn');
    const sandboxModal = document.getElementById('razorpay-sandbox-modal');
    const sandboxApproveBtn = document.getElementById('sandbox-approve-btn');
    const sandboxDeclineBtn = document.getElementById('sandbox-decline-btn');

    function openPaymentGateway() {
        if (!isTestSimulator && typeof window.Razorpay === 'function') {
            const options = {
                key: @json($razorpayConfig['key_id']),
                amount: @json($razorpayConfig['amount']),
                currency: @json($razorpayConfig['currency']),
                name: @json($razorpayConfig['name']),
                description: @json($razorpayConfig['description']),
                order_id: @json($razorpayConfig['razorpay_order_id']),
                prefill: {
                    name: @json($order->shipping_name),
                    email: @json(auth()->user()->email),
                    contact: @json($order->shipping_phone)
                },
                theme: {
                    color: '#ef233c'
                },
                handler: function (response) {
                    orderIdInput.value = response.razorpay_order_id;
                    paymentIdInput.value = response.razorpay_payment_id;
                    signatureInput.value = response.razorpay_signature;
                    verifyForm.submit();
                }
            };

            const rzp = new window.Razorpay(options);
            rzp.on('payment.failed', function (response) {
                if (failureReasonInput && response.error && response.error.description) {
                    failureReasonInput.value = response.error.description;
                }
                failedForm.submit();
            });
            rzp.open();
            return;
        }

        // Open built-in Razorpay Sandbox Modal when placeholder test credentials are used
        if (sandboxModal) {
            sandboxModal.classList.remove('hidden');
            sandboxModal.classList.add('flex');
        }
    }

    if (launchBtn) {
        launchBtn.addEventListener('click', openPaymentGateway);
    }

    if (sandboxApproveBtn) {
        sandboxApproveBtn.addEventListener('click', function () {
            paymentIdInput.value = @json($razorpayConfig['simulated_payment_id']);
            signatureInput.value = @json($razorpayConfig['simulated_signature']);
            verifyForm.submit();
        });
    }

    if (sandboxDeclineBtn) {
        sandboxDeclineBtn.addEventListener('click', function () {
            if (failureReasonInput) {
                failureReasonInput.value = 'Payment declined by bank during authorization.';
            }
            failedForm.submit();
        });
    }

    if (cancelBtn) {
        cancelBtn.addEventListener('click', function () {
            if (failureReasonInput) {
                failureReasonInput.value = 'Payment cancelled by customer.';
            }
            failedForm.submit();
        });
    }
});
</script>
@endpush

